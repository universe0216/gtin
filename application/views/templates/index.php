<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$templates = $templates ?? array();
?>
<div class="templates-page">
	<h1 class="h4 mb-2"><?php echo html_escape(app_line('title_templates')); ?></h1>
	<p class="text-muted mb-3"><?php echo html_escape(app_line('templates_intro')); ?></p>

	<?php if ( ! empty($success)): ?>
		<div class="alert alert-success" role="alert"><?php echo html_escape($success); ?></div>
	<?php endif; ?>

	<?php if ( ! empty($error)): ?>
		<div class="alert alert-danger" role="alert"><?php echo html_escape($error); ?></div>
	<?php endif; ?>

	<div class="row g-3">
		<?php foreach ($templates as $template): ?>
			<div class="col-lg-6">
				<div class="app-panel p-4 h-100">
					<h2 class="h5 mb-2"><?php echo html_escape($template['title']); ?></h2>
					<p class="text-muted small"><?php echo html_escape($template['hint']); ?></p>

					<dl class="row small mb-3">
						<dt class="col-sm-4 text-muted"><?php echo html_escape(app_line('templates_current_file')); ?></dt>
						<dd class="col-sm-8 mb-1"><?php echo html_escape($template['file']); ?></dd>
						<dt class="col-sm-4 text-muted"><?php echo html_escape(app_line('templates_size')); ?></dt>
						<dd class="col-sm-8 mb-1"><?php echo $template['exists'] ? html_escape($template['size']) : html_escape(app_line('templates_missing_file')); ?></dd>
						<dt class="col-sm-4 text-muted"><?php echo html_escape(app_line('templates_modified')); ?></dt>
						<dd class="col-sm-8 mb-0"><?php echo $template['exists'] ? html_escape($template['modified']) : '—'; ?></dd>
					</dl>

					<?php if ($template['exists']): ?>
						<a class="btn btn-outline-secondary btn-sm mb-3" href="<?php echo site_url('templates/download/'.$template['key']); ?>">
							<i class="fas fa-download me-1"></i> <?php echo html_escape(app_line('common_download')); ?>
						</a>
					<?php endif; ?>

					<form method="post" action="<?php echo site_url('templates/replace'); ?>" enctype="multipart/form-data">
						<input type="hidden" name="template" value="<?php echo html_escape($template['key']); ?>">
						<label class="form-label" for="template_file_<?php echo html_escape($template['key']); ?>">
							<?php echo html_escape(app_line('templates_choose_file')); ?>
						</label>
						<input
							class="form-control mb-3"
							type="file"
							name="template_file"
							id="template_file_<?php echo html_escape($template['key']); ?>"
							accept=".doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
							required
						>
						<button type="submit" class="btn btn-primary" data-mdb-ripple-init>
							<i class="fas fa-upload me-1"></i> <?php echo html_escape(app_line('templates_replace')); ?>
						</button>
					</form>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</div>
