<?php
/**
 * Queued email delivery for bulk sends.
 *
 * @package Dr_Organics_Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DOA_Email_Queue
 */
class DOA_Email_Queue {

	const BATCH_SIZE = 50;
	const MAX_ATTEMPTS = 3;

	/**
	 * Add an email to the queue.
	 *
	 * @param string               $to           Recipient email.
	 * @param string               $template_key Template key.
	 * @param array<string, mixed> $payload      Template replacements and metadata.
	 * @param int                  $member_id    Member ID.
	 * @return int|false
	 */
	public static function enqueue( $to, $template_key, $payload = array(), $member_id = 0 ) {
		global $wpdb;

		$to = sanitize_email( $to );

		if ( ! is_email( $to ) ) {
			return false;
		}

		$inserted = $wpdb->insert(
			doa_table( 'email_queue' ),
			array(
				'to_email'      => $to,
				'member_id'     => absint( $member_id ),
				'template_key'  => sanitize_key( $template_key ),
				'payload'       => wp_json_encode( $payload ),
				'status'        => 'pending',
				'attempts'      => 0,
				'last_error'    => '',
				'scheduled_at'  => current_time( 'mysql' ),
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Queue the same template for many members.
	 *
	 * @param string               $template_key Template key.
	 * @param int[]                $member_ids   Member IDs.
	 * @param array<string, mixed> $base_payload Shared merge tags.
	 * @return int Number queued.
	 */
	public static function enqueue_members( $template_key, $member_ids, $base_payload = array() ) {
		$queued = 0;

		foreach ( $member_ids as $member_id ) {
			$member = DOA_Members::get_by_id( (int) $member_id );

			if ( ! $member || empty( $member->email ) ) {
				continue;
			}

			$registry = DOA_Email_Types::get_registry();
			$meta     = $registry[ $template_key ] ?? array();

			if ( ! empty( $meta['is_marketing'] ) && DOA_Email_Unsubscribe::is_unsubscribed( (int) $member_id ) ) {
				continue;
			}

			$payload = array_merge(
				$base_payload,
				DOA_Email::build_member_tags( $member )
			);

			if ( self::enqueue( $member->email, $template_key, $payload, (int) $member_id ) ) {
				++$queued;
			}
		}

		return $queued;
	}

	/**
	 * Process a batch of queued emails.
	 *
	 * @return array{processed: int, sent: int, failed: int}
	 */
	public static function process_batch() {
		global $wpdb;

		$table = doa_table( 'email_queue' );
		$now   = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}`
				WHERE status IN ('pending', 'failed')
				AND attempts < %d
				AND scheduled_at <= %s
				ORDER BY id ASC
				LIMIT %d",
				self::MAX_ATTEMPTS,
				$now,
				self::BATCH_SIZE
			)
		);

		$stats = array(
			'processed' => 0,
			'sent'      => 0,
			'failed'    => 0,
		);

		if ( ! is_array( $rows ) ) {
			return $stats;
		}

		foreach ( $rows as $row ) {
			++$stats['processed'];

			$wpdb->update(
				$table,
				array( 'status' => 'processing' ),
				array( 'id' => (int) $row->id ),
				array( '%s' ),
				array( '%d' )
			);

			$payload = json_decode( $row->payload ?? '{}', true );
			if ( ! is_array( $payload ) ) {
				$payload = array();
			}

			$result = DOA_Email::deliver_template(
				$row->template_key,
				$row->to_email,
				$payload,
				(int) $row->member_id,
				false
			);

			if ( $result['success'] ) {
				++$stats['sent'];
				$wpdb->update(
					$table,
					array(
						'status'   => 'sent',
						'attempts' => (int) $row->attempts + 1,
					),
					array( 'id' => (int) $row->id ),
					array( '%s', '%d' ),
					array( '%d' )
				);
				continue;
			}

			++$stats['failed'];
			$attempts = (int) $row->attempts + 1;
			$status   = $attempts >= self::MAX_ATTEMPTS ? 'failed' : 'failed';

			$wpdb->update(
				$table,
				array(
					'status'       => $status,
					'attempts'     => $attempts,
					'last_error'   => sanitize_textarea_field( $result['error'] ?? '' ),
					'scheduled_at' => gmdate( 'Y-m-d H:i:s', strtotime( '+15 minutes', current_time( 'timestamp' ) ) ),
				),
				array( 'id' => (int) $row->id ),
				array( '%s', '%d', '%s', '%s' ),
				array( '%d' )
			);
		}

		return $stats;
	}

	/**
	 * Pending queue count.
	 *
	 * @return int
	 */
	public static function count_pending() {
		global $wpdb;

		$table = doa_table( 'email_queue' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is plugin-controlled.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE status IN ('pending', 'failed') AND attempts < %d",
				self::MAX_ATTEMPTS
			)
		);
	}
}
