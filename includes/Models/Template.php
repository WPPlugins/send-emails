<?php
/**
 * Email template model.
 *
 * @since 2.8.0
 * @package SendEmails\Models
 */

namespace SendEmails\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Class Template.
 *
 * A user-saved email template (name, description, HTML body). Built-in
 * designs are not stored: see `Emails\Templates::get_builtin()`.
 *
 * The table was created by Send Emails Pro 1.1.0 (without `description`);
 * the free plugin owns it since 2.8.0, so existing saved templates carry
 * over unchanged.
 *
 * @property int    $id ID.
 * @property string $name Template name.
 * @property string $description Short description.
 * @property string $html Body HTML.
 * @property string $created_at Created date.
 * @property string $updated_at Updated date.
 *
 * @since 2.8.0
 */
class Template extends Model {

	/**
	 * Table name without prefix.
	 *
	 * @var string
	 */
	protected $table = 'sende_templates';

	/**
	 * Object type.
	 *
	 * @var string
	 */
	protected $object_type = 'template';

	/**
	 * Columns with defaults.
	 *
	 * @var array
	 */
	protected $columns = array(
		'id'          => null,
		'name'        => '',
		'description' => '',
		'html'        => '',
		'created_at'  => null,
		'updated_at'  => null,
	);

	/**
	 * Casts.
	 *
	 * @var array
	 */
	protected $casts = array(
		'id'         => 'int',
		'created_at' => 'datetime',
		'updated_at' => 'datetime',
	);

	/**
	 * Searchable columns.
	 *
	 * @var array
	 */
	protected $searchable = array( 'name', 'description' );

	/**
	 * Validate before save.
	 *
	 * @since 2.8.0
	 * @return true|\WP_Error
	 */
	protected function validate() {
		if ( '' === trim( (string) $this->attributes['name'] ) ) {
			return new \WP_Error( 'missing_name', __( 'A template needs a name.', 'send-emails' ) );
		}

		if ( '' === trim( wp_strip_all_tags( (string) $this->attributes['html'], true ) ) && false === strpos( (string) $this->attributes['html'], '<img' ) ) {
			return new \WP_Error( 'missing_html', __( 'A template needs some content.', 'send-emails' ) );
		}

		return true;
	}

	/**
	 * Shape used by the admin app (editor menu + Templates page).
	 *
	 * @since 2.8.0
	 * @return array
	 */
	public function to_editor() {
		return array(
			'id'          => 'saved-' . $this->id,
			'templateId'  => (int) $this->id,
			'source'      => 'saved',
			'title'       => $this->name,
			'description' => (string) $this->description,
			'html'        => (string) $this->html,
			'updated_at'  => $this->updated_at,
		);
	}
}
