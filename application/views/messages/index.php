<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$messages = $messages ?? array();
?>
<div class="messages-page">
	<div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
		<div>
			<h1 class="h4 mb-1"><?php echo html_escape($title); ?></h1>
			<p class="text-muted small mb-0"><?php echo html_escape(app_line('messages_intro')); ?></p>
		</div>
		<button type="button" class="btn btn-primary btn-sm" id="messagesAddBtn" data-mdb-ripple-init>
			<i class="fas fa-plus me-1"></i> <?php echo html_escape(app_line('messages_add')); ?>
		</button>
	</div>

	<div class="app-panel">
		<div class="table-responsive">
			<table class="table table-sm align-middle mb-0">
				<thead>
					<tr>
						<th class="messages-index-col">#</th>
						<th><?php echo html_escape(app_line('messages_content')); ?></th>
						<th style="width: 42%"><?php echo html_escape(app_line('messages_condition')); ?></th>
						<th style="width: 8rem"></th>
					</tr>
				</thead>
				<tbody id="messagesTableBody">
					<?php if (empty($messages)): ?>
						<tr id="messagesEmptyRow">
							<td colspan="4" class="text-muted py-4"><?php echo html_escape(app_line('messages_empty')); ?></td>
						</tr>
					<?php else: ?>
						<?php foreach ($messages as $index => $message): ?>
							<tr data-id="<?php echo (int) $message['id']; ?>">
								<td class="messages-index"><?php echo (int) $index + 1; ?></td>
								<td class="messages-content"><?php echo nl2br(html_escape($message['content'])); ?></td>
								<td><pre class="messages-condition mb-0"><?php echo html_escape($message['condition'] !== NULL && $message['condition'] !== '' ? $message['condition'] : app_line('messages_condition_all')); ?></pre></td>
								<td class="text-end text-nowrap">
									<button type="button" class="btn btn-outline-secondary btn-sm messages-edit-btn" data-id="<?php echo (int) $message['id']; ?>" data-mdb-ripple-init><?php echo html_escape(app_line('common_edit')); ?></button>
									<button type="button" class="btn btn-outline-danger btn-sm messages-delete-btn" data-id="<?php echo (int) $message['id']; ?>" data-mdb-ripple-init><?php echo html_escape(app_line('common_delete')); ?></button>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>

<div class="modal fade" id="messagesEditModal" tabindex="-1" aria-labelledby="messagesEditModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg modal-dialog-scrollable">
		<div class="modal-content">
			<form id="messagesEditForm">
				<div class="modal-header">
					<h5 class="modal-title" id="messagesEditModalLabel"><?php echo html_escape(app_line('messages_add')); ?></h5>
					<button type="button" class="btn-close btn-close-white" data-mdb-dismiss="modal" aria-label="<?php echo html_escape(app_line('common_close')); ?>"></button>
				</div>
				<div class="modal-body">
					<div id="messagesFormAlert" class="alert d-none" role="alert"></div>
					<input type="hidden" id="messagesId" value="">
					<div class="mb-3">
						<label class="form-label" for="messagesContent"><?php echo html_escape(app_line('messages_content')); ?></label>
						<textarea class="form-control" id="messagesContent" rows="4" required></textarea>
					</div>
					<div class="mb-2">
						<label class="form-label" for="messagesCondition"><?php echo html_escape(app_line('messages_condition')); ?></label>
						<textarea class="form-control font-monospace" id="messagesCondition" rows="8" spellcheck="false" placeholder='{"field":"name","op":"includes","value":"Export"}'></textarea>
					</div>
					<p class="text-muted small mb-2"><?php echo html_escape(app_line('messages_condition_hint')); ?></p>
					<pre class="messages-condition-sample mb-0"><?php echo html_escape('{"or":[{"field":"name","op":"includes","value":"Export"},{"field":"standard_number","op":"equals","value":"AB 1234:2026"}]}'); ?></pre>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary" data-mdb-dismiss="modal" data-mdb-ripple-init><?php echo html_escape(app_line('common_cancel')); ?></button>
					<button type="submit" class="btn btn-primary" id="messagesSaveBtn" data-mdb-ripple-init><?php echo html_escape(app_line('common_save')); ?></button>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
	window.MESSAGES_CONFIG = <?php echo json_encode(array(
		'saveUrl'   => site_url('messages/save'),
		'deleteUrl' => site_url('messages/delete'),
		'messages'  => array_map(function ($message) {
			return array(
				'id'        => (int) $message['id'],
				'content'   => (string) $message['content'],
				'condition' => $message['condition'] === NULL ? '' : (string) $message['condition'],
			);
		}, $messages),
	), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
