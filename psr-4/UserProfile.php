<?php
/**
 * User profile
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\FreeScoutMcpServer
 */

declare(strict_types=1);

namespace SolveBeam\FreeScoutMcpServer;

use WP_User;

/**
 * User profile class
 *
 * Adds a FreeScout email address field to the WordPress user profile, for a
 * user whose FreeScout account has another email address than the WordPress
 * account. Only administrators can change it, so that a user cannot act as
 * another FreeScout user.
 */
final class UserProfile {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'show_user_profile', $this->render( ... ) );
		\add_action( 'edit_user_profile', $this->render( ... ) );

		\add_action( 'personal_options_update', $this->save( ... ) );
		\add_action( 'edit_user_profile_update', $this->save( ... ) );
	}

	/**
	 * Get the FreeScout email address of a WordPress user.
	 *
	 * @param WP_User $user WordPress user.
	 * @return string
	 */
	public static function get_email( WP_User $user ): string {
		$email = Format::string( \get_user_meta( $user->ID, 'solvebeam_freescout_email', true ) );

		if ( '' !== $email ) {
			return $email;
		}

		return (string) $user->user_email;
	}

	/**
	 * Render the field.
	 *
	 * @param WP_User $user WordPress user.
	 * @return void
	 */
	private function render( WP_User $user ): void {
		$can_edit = \current_user_can( 'manage_options' );

		$value = Format::string( \get_user_meta( $user->ID, 'solvebeam_freescout_email', true ) );

		if ( ! $can_edit && '' === $value ) {
			return;
		}

		?>
		<h2><?php \esc_html_e( 'FreeScout', 'solvebeam-mcp-server-for-freescout' ); ?></h2>

		<table class="form-table" role="presentation">
			<tr>
				<th>
					<label for="solvebeam_freescout_email"><?php \esc_html_e( 'FreeScout email address', 'solvebeam-mcp-server-for-freescout' ); ?></label>
				</th>
				<td>
					<input type="email" id="solvebeam_freescout_email" name="solvebeam_freescout_email" value="<?php echo \esc_attr( $value ); ?>" placeholder="<?php echo \esc_attr( $user->user_email ); ?>" class="regular-text ltr" <?php \disabled( $can_edit, false ); ?> />

					<p class="description">
						<?php \esc_html_e( 'The email address of the FreeScout user that the MCP server acts as. Leave empty to use the email address of this WordPress user. Only administrators can change it.', 'solvebeam-mcp-server-for-freescout' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the field.
	 *
	 * WordPress checks the nonce of the profile form before these actions.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return void
	 */
	private function save( int $user_id ): void {
		if ( $user_id < 1 || ! \current_user_can( 'manage_options' ) || ! \current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		$value = \filter_input( \INPUT_POST, 'solvebeam_freescout_email', \FILTER_UNSAFE_RAW );

		if ( ! \is_string( $value ) ) {
			return;
		}

		$email = \sanitize_email( $value );

		if ( '' === $email ) {
			\delete_user_meta( $user_id, 'solvebeam_freescout_email' );

			return;
		}

		\update_user_meta( $user_id, 'solvebeam_freescout_email', $email );
	}
}
