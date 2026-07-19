<?php
/**
 * WordPress core integration.
 *
 * @since 2.3.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class WordPressCore.
 *
 * Captures new user registrations and comment authors as contacts.
 * Disabled by default like every integration — enabling it is the site
 * owner's explicit opt-in.
 *
 * @since 2.3.0
 */
class WordPressCore extends FormIntegration {

	/**
	 * Integration ID.
	 *
	 * @var string
	 */
	protected $id = 'wordpress';

	/**
	 * Constructor.
	 *
	 * @since 2.3.0
	 */
	public function __construct() {
		$this->name = __( 'WordPress users & comments', 'send-emails' );
	}

	/**
	 * Always available — it is WordPress itself.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public function is_available() {
		return true;
	}

	/**
	 * Hook registrations and comments.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function register() {
		add_action( 'user_register', array( $this, 'handle_user' ) );
		add_action( 'comment_post', array( $this, 'handle_comment' ), 10, 2 );
	}

	/**
	 * Capture a new user as a contact.
	 *
	 * @param int $user_id The new user ID.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function handle_user( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user || empty( $user->user_email ) ) {
			return;
		}

		$contact = $this->process(
			array(
				'email'      => $user->user_email,
				'first_name' => $user->first_name,
				'last_name'  => $user->last_name,
			),
			'user_register'
		);

		if ( $contact && ! $contact->user_id ) {
			$contact->user_id = $user_id;
			$contact->save();
		}
	}

	/**
	 * Capture an approved comment author as a contact.
	 *
	 * @param int        $comment_id The comment ID.
	 * @param int|string $approved Approval status.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function handle_comment( $comment_id, $approved ) {
		if ( 1 !== (int) $approved ) {
			return;
		}

		$comment = get_comment( $comment_id );
		if ( ! $comment || empty( $comment->comment_author_email ) ) {
			return;
		}

		$this->process(
			array(
				'email'      => $comment->comment_author_email,
				'first_name' => $comment->comment_author,
			),
			'comment'
		);
	}
}
