<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use BotBlocker\Component\Base;
?><div class="modal fade" id="editAsnModal" tabindex="-1" aria-labelledby="editAsnModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="editAsnModalLabel"><?php esc_html_e( 'Edit ASN Rule', 'botblocker-security' ); ?></h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body">
				<form id="editAsnForm">
					<input type="hidden" name="id" value="">
					<div class="row mb-3">
						<div class="col-md-6">
							<div class="bbcs_text_input">
								<div class="bbcs_label_input_box">
									<span class="bbcs-label-input"><?php esc_html_e( 'Priority', 'botblocker-security' ); ?></span><?php echo Base::help( __( 'ASN rule priority (1-100)', 'botblocker-security' ), BotBlockerDocs::url( 'asn-priority' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
								</div>
								<div class="bbcs_text_input_inner">
									<input type="range" class="bbcs_text_input_input" id="editAsnPriority" name="priority" min="1" max="100" required>
									<output for="editAsnPriority" id="editAsnPriorityValue"></output>
								</div>
							</div>
						</div>
						<div class="col-md-6">
							<div class="bbcs_text_input">
								<div class="bbcs_label_input_box">
									<span class="bbcs-label-input"><?php esc_html_e( 'Rule', 'botblocker-security' ); ?></span><?php echo Base::help( __( 'Action for this ASN', 'botblocker-security' ), BotBlockerDocs::url( 'asn-rule' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
								</div>
								<div class="bbcs_text_input_inner">
									<select class="bbcs_select_input_input" id="editAsnRule" name="rule" required>
										<option value="allow"><?php esc_html_e( 'Allow', 'botblocker-security' ); ?></option>
										<option value="gray"><?php esc_html_e( 'Gray', 'botblocker-security' ); ?></option>
										<option value="dark"><?php esc_html_e( 'Dark', 'botblocker-security' ); ?></option>
										<option value="block"><?php esc_html_e( 'Block', 'botblocker-security' ); ?></option>
									</select>
								</div>
							</div>
						</div>
					</div>
					<div class="row mb-3">
						<div class="col-md-6">
							<div class="bbcs_text_input">
								<div class="bbcs_label_input_box">
									<span class="bbcs-label-input"><?php esc_html_e( 'ASN Number', 'botblocker-security' ); ?></span><?php echo Base::help( __( 'Autonomous System Number', 'botblocker-security' ), BotBlockerDocs::url( 'asn-number' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
								</div>
								<div class="bbcs_text_input_inner">
									<input type="text" inputmode="numeric" pattern="[0-9]{1,20}" maxlength="20" class="bbcs_text_input_input bbcs-ltr" id="editAsnNum" name="asnum" required>
								</div>
							</div>
						</div>
						<div class="col-md-6">
							<div class="bbcs_text_input">
								<div class="bbcs_label_input_box">
									<span class="bbcs-label-input"><?php esc_html_e( 'AS Name', 'botblocker-security' ); ?></span><?php echo Base::help( __( 'Autonomous System Name (optional)', 'botblocker-security' ), BotBlockerDocs::url( 'asn-name' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
								</div>
								<div class="bbcs_text_input_inner">
									<input type="text" class="bbcs_text_input_input" id="editAsnName" name="asname">
								</div>
							</div>
						</div>
					</div>
					<div class="row mb-3">
						<div class="col-md-12">
							<div class="bbcs_text_input">
								<div class="bbcs_label_input_box">
									<span class="bbcs-label-input"><?php esc_html_e( 'Comment', 'botblocker-security' ); ?></span><?php echo Base::help( __( 'Optional comment for this ASN rule', 'botblocker-security' ), BotBlockerDocs::url( 'asn-comment' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
								</div>
								<div class="bbcs_text_input_inner">
									<textarea class="bbcs_text_input_input" id="editAsnComment" name="comment" rows="2"></textarea>
								</div>
							</div>
						</div>
					</div>
				</form>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary btn-xs" data-bs-dismiss="modal"><?php esc_html_e( 'Close', 'botblocker-security' ); ?></button>
				<button type="submit" form="editAsnForm" class="btn btn-primary btn-xs"><?php esc_html_e( 'Save', 'botblocker-security' ); ?></button>
			</div>
		</div>
	</div>
</div>
