<?php
/**
 * Contacts list table.
 *
 * @since 1.0.0
 * @package SendEmails\Admin\views
 *
 * @var object $list_table Contacts list table.
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

?>
<div class="wrap">
	<h1 class="wp-heading-inline">
		<?php esc_html_e( 'Contacts', 'send-emails' ); ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=sende-contacts&add' ) ); ?>" class="page-title-action">
			<?php esc_html_e( 'Add New', 'send-emails' ); ?>
		</a>
	</h1>
	<hr class="wp-header-end">
	<form id="sende-contacts-table" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
		<?php
		$list_table->views();
		$list_table->search_box( __( 'Search', 'send-emails' ), 'search' );
		$list_table->display();
		?>
		<input type="hidden" name="page" value="sende-contacts">
	</form>
</div>
<?php
