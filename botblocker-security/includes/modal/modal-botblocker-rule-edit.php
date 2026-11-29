<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use BotBlocker\Component\Base;
?><div class="modal fade" id="editRuleModal" tabindex="-1" aria-labelledby="editRuleModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="editRuleModalLabel"><?php esc_html_e( 'Edit Generic Rule', 'botblocker-security' ); ?></h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body">
				<form id="editRuleForm">
					<input type="hidden" name="id">
					<div class="row mb-3">
						<div class="col-md-6">
							<div class="bbcs_text_input">
								<div class="bbcs_label_input_box">
									<span class="bbcs-label-input"><?php esc_html_e( 'Type', 'botblocker-security' ); ?></span><?php echo Base::help( __( 'Select rule type', 'botblocker-security' ), BotBlockerDocs::url( 'rules-type' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
								</div>
								<div class="bbcs_text_input_inner">
									<select class="bbcs_select_input_input" id="edit-rule-type" name="type" required>
										<option value="useragent"><?php esc_html_e( 'User Agent', 'botblocker-security' ); ?></option>
										<option value="ptr"><?php esc_html_e( 'PTR', 'botblocker-security' ); ?></option>
										<option value="referer"><?php esc_html_e( 'Referer', 'botblocker-security' ); ?></option>
										<option value="lang"><?php esc_html_e( 'Language', 'botblocker-security' ); ?></option>
										<option value="uri"><?php esc_html_e( 'URI', 'botblocker-security' ); ?></option>
										<option value="httpaccept"><?php esc_html_e( 'HTTP Accept', 'botblocker-security' ); ?></option>
										<option value="page"><?php esc_html_e( 'Page', 'botblocker-security' ); ?></option>
										<option value="asname"><?php esc_html_e( 'AS Name', 'botblocker-security' ); ?></option>
										<option value="asnum"><?php esc_html_e( 'AS Number', 'botblocker-security' ); ?></option>
										<option value="country"><?php esc_html_e( 'Country', 'botblocker-security' ); ?></option>
										<option value="scriptname"><?php esc_html_e( 'Script Name', 'botblocker-security' ); ?></option>
										<option value="ym_uid"><?php esc_html_e( 'Yandex.Metrica ID', 'botblocker-security' ); ?></option>
										<option value="ga_uid"><?php esc_html_e( 'Google Analytics ID', 'botblocker-security' ); ?></option>
									</select>
								</div>
							</div>
						</div>
						<div class="col-md-6">
							<div class="bbcs_text_input">
								<div class="bbcs_label_input_box">
									<span class="bbcs-label-input"><?php esc_html_e( 'Priority', 'botblocker-security' ); ?></span><?php echo Base::help( __( 'Rule priority (1-100)', 'botblocker-security' ), BotBlockerDocs::url( 'rules-priority' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
								</div>
								<div class="bbcs_text_input_inner">
									<input type="range" class="bbcs_text_input_input" id="edit-rule-priority" name="priority" min="1" max="100" required>
									<output for="edit-rule-priority" id="edit-rule-priority-value"></output>
								</div>
							</div>
						</div>
					</div>
					<div class="row mb-3">
						<div class="col-md-6">
							<div class="bbcs_text_input">
								<div class="bbcs_label_input_box">
									<span class="bbcs-label-input"><?php esc_html_e( 'Data', 'botblocker-security' ); ?></span><?php echo Base::help( __( 'Value to match - format depends on selected type (e.g. user agent string, referer URL, language code, country code, URI path)', 'botblocker-security' ), BotBlockerDocs::url( 'rules-data' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
								</div>
								<div class="bbcs_text_input_inner">
									<textarea class="bbcs_text_input_input bbcs-ltr" id="edit-rule-data" name="data" rows="3"></textarea>
								</div>
							</div>
						</div>
						<div class="col-md-6">
							<div class="bbcs_text_input">
								<div class="bbcs_label_input_box">
									<span class="bbcs-label-input"><?php esc_html_e( 'Comment', 'botblocker-security' ); ?></span><?php echo Base::help( __( 'Comment for this rule', 'botblocker-security' ), BotBlockerDocs::url( 'rules-comment' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
								</div>
								<div class="bbcs_text_input_inner">
									<textarea class="bbcs_text_input_input" id="edit-rule-comment" name="comment" rows="3"></textarea>
								</div>
							</div>
						</div>
					</div>
					<div class="row mb-3">
						<div class="col-md-6">
							<div class="bbcs_text_input">
								<div class="bbcs_label_input_box">
									<span class="bbcs-label-input"><?php esc_html_e( 'Rule', 'botblocker-security' ); ?></span><?php echo Base::help( __( 'Rule action', 'botblocker-security' ), BotBlockerDocs::url( 'rules-rule' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
								</div>
								<div class="bbcs_text_input_inner">
									<select class="bbcs_select_input_input" id="edit-rule-rule" name="rule" required>
										<option value="allow"><?php esc_html_e( 'Allow', 'botblocker-security' ); ?></option>
										<option value="gray"><?php esc_html_e( 'Gray', 'botblocker-security' ); ?></option>
										<option value="dark"><?php esc_html_e( 'Dark', 'botblocker-security' ); ?></option>
										<option value="block"><?php esc_html_e( 'Block', 'botblocker-security' ); ?></option>
										<option value="permanently_ban"><?php esc_html_e( 'Permanently Ban', 'botblocker-security' ); ?></option>
									</select>
								</div>
							</div>
						</div>
						<div class="col-md-6">
							<div class="bbcs_text_input">
								<div class="bbcs_label_input_box">
									<span class="bbcs-label-input"><?php esc_html_e( 'Expires', 'botblocker-security' ); ?></span><?php echo Base::help( __( 'Rule expiration date and time', 'botblocker-security' ), BotBlockerDocs::url( 'rules-expires' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
								</div>
								<div class="bbcs_text_input_inner">
									<input type="datetime-local" class="bbcs_text_input_input" id="edit-rule-expires" name="expires" required>
								</div>
							</div>
						</div>
					</div>
				</form>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary btn-xs" data-bs-dismiss="modal"><?php esc_html_e( 'Close', 'botblocker-security' ); ?></button>
				<button type="submit" form="editRuleForm" class="btn btn-primary btn-xs"><?php esc_html_e( 'Save', 'botblocker-security' ); ?></button>
			</div>
		</div>
	</div>
</div>
