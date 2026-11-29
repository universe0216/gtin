<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$posted = $posted ?? array();
$selected_type = $posted['barcode_type'] ?? 'GS1-128';
$selected_ai = $posted['gs1_ai'] ?? '8018';
$start_number = $posted['start_number'] ?? '';
$barcode_count = $posted['barcode_count'] ?? '';
$show_ai = barcode_normalize_1d_type($selected_type) === 'gs1128';
$style = array_merge($barcode_style ?? array(), array_intersect_key($posted, $barcode_style ?? array()));
$selected_font = $style['font'] ?? '';
?>
<div class="tools-checksum-page">
	<h1 class="h4 mb-3"><?php echo html_escape(app_line('title_barcode_generator')); ?></h1>
	<?php if ( ! empty($error)): ?>
		<div class="alert alert-danger" role="alert"><?php echo html_escape($error); ?></div>
	<?php endif; ?>
	<div class="tools-generator-layout">
		<div class="app-panel p-4 tools-generator-panel">
		<p class="text-muted mb-4"><?php echo html_escape(app_line('generator_intro')); ?></p>
		<form method="post" action="<?php echo site_url('tools/barcode_generator'); ?>" id="barcodeGeneratorForm" data-preview-url="<?php echo site_url('tools/barcode_preview'); ?>">

			<div class="row">
				<div class="mb-3 col-md-6">
					<label class="form-label" for="generatorType"><?php echo html_escape(app_line('checksum_type')); ?></label>
					<select class="form-select" id="generatorType" name="barcode_type">
						<?php foreach ($barcode_types as $type): ?>
							<?php $body_length = barcode_generator_body_length($type); ?>
							<option
								value="<?php echo html_escape($type); ?>"
								data-length="<?php echo $body_length === NULL ? 0 : (int) $body_length; ?>"
								<?php echo $type === $selected_type ? 'selected' : ''; ?>
							><?php echo html_escape($type); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="mb-3 col-md-6<?php echo $show_ai ? '' : ' d-none'; ?>" id="generatorAiRow">
					<label class="form-label" for="generatorAi"><?php echo html_escape(app_line('reg_gs1_ai')); ?></label>
					<select class="form-select" id="generatorAi" name="gs1_ai">
						<option value="8017" <?php echo $selected_ai === '8017' ? 'selected' : ''; ?>>8017</option>
						<option value="8018" <?php echo $selected_ai === '8018' ? 'selected' : ''; ?>>8018</option>
					</select>
				</div>
				<div class="mb-3">
					<label class="form-label" for="generatorStart"><?php echo html_escape(app_line('generator_start')); ?></label>
					<input
						type="text"
						class="form-control"
						id="generatorStart"
						name="start_number"
						value="<?php echo html_escape($start_number); ?>"
						inputmode="numeric"
						autocomplete="off"
						spellcheck="false"
					>
					<p class="text-muted small mt-2 mb-0" id="generatorHint"></p>
				</div>
				<div class="mb-3">
					<label class="form-label" for="generatorChecksum"><?php echo html_escape(app_line('checksum_digit')); ?></label>
					<input
						type="text"
						class="form-control"
						id="generatorChecksum"
						readonly
						tabindex="-1"
					>
				</div>
				<div class="mb-4">
					<label class="form-label" for="generatorCount"><?php echo html_escape(app_line('generator_count_label')); ?></label>
					<input
						type="number"
						class="form-control"
						id="generatorCount"
						name="barcode_count"
						value="<?php echo html_escape($barcode_count); ?>"
						min="1"
						max="1000"
						step="1"
						inputmode="numeric"
					>
				</div>
			</div>
			<div class="mb-4">
				<p class="form-label mb-2"><?php echo html_escape(app_line('generator_style')); ?></p>
				<div class="tools-generator-style">
					<div>
						<label class="form-label" for="generatorBarHeight"><?php echo html_escape(app_line('generator_bar_height')); ?></label>
						<input class="form-control" type="number" id="generatorBarHeight" name="bar_height" min="24" max="400" step="1" value="<?php echo (int) ($style['bar_height'] ?? 78); ?>">
					</div>
					<div>
						<label class="form-label" for="generatorBarWidth"><?php echo html_escape(app_line('generator_bar_width')); ?></label>
						<input class="form-control" type="number" id="generatorBarWidth" name="bar_width" min="1" max="8" step="1" value="<?php echo (int) ($style['bar_width'] ?? 2); ?>">
					</div>
					<div>
						<label class="form-label" for="generatorPaddingTop"><?php echo html_escape(app_line('generator_padding_top')); ?></label>
						<input class="form-control" type="number" id="generatorPaddingTop" name="padding_top" min="0" max="80" step="1" value="<?php echo (int) ($style['padding_top'] ?? 8); ?>">
					</div>
					<div>
						<label class="form-label" for="generatorPaddingRight"><?php echo html_escape(app_line('generator_padding_right')); ?></label>
						<input class="form-control" type="number" id="generatorPaddingRight" name="padding_right" min="0" max="80" step="1" value="<?php echo (int) ($style['padding_right'] ?? 8); ?>">
					</div>
					<div>
						<label class="form-label" for="generatorPaddingBottom"><?php echo html_escape(app_line('generator_padding_bottom')); ?></label>
						<input class="form-control" type="number" id="generatorPaddingBottom" name="padding_bottom" min="0" max="80" step="1" value="<?php echo (int) ($style['padding_bottom'] ?? 8); ?>">
					</div>
					<div>
						<label class="form-label" for="generatorPaddingLeft"><?php echo html_escape(app_line('generator_padding_left')); ?></label>
						<input class="form-control" type="number" id="generatorPaddingLeft" name="padding_left" min="0" max="80" step="1" value="<?php echo (int) ($style['padding_left'] ?? 8); ?>">
					</div>
					<div>
						<label class="form-label" for="generatorFontSize"><?php echo html_escape(app_line('generator_font_size')); ?></label>
						<input class="form-control" type="number" id="generatorFontSize" name="font_size" min="8" max="72" step="1" value="<?php echo (int) ($style['font_size'] ?? 14); ?>">
					</div>
					<div>
						<label class="form-label" for="generatorLetterSpacing"><?php echo html_escape(app_line('generator_letter_spacing')); ?></label>
						<input class="form-control" type="number" id="generatorLetterSpacing" name="letter_spacing" min="-40" max="80" step="1" value="<?php echo (int) ($style['letter_spacing'] ?? 0); ?>">
					</div>
					<div>
						<label class="form-label" for="generatorTextGap"><?php echo html_escape(app_line('generator_text_gap')); ?></label>
						<input class="form-control" type="number" id="generatorTextGap" name="text_gap" min="0" max="80" step="1" value="<?php echo (int) ($style['text_gap'] ?? 4); ?>">
					</div>
					<div>
						<label class="form-label" for="generatorScale"><?php echo html_escape(app_line('generator_scale')); ?></label>
						<input class="form-control" type="number" id="generatorScale" name="scale" min="0.25" max="4" step="any" value="<?php echo html_escape($style['scale'] ?? 1); ?>">
					</div>
					<div>
						<label class="form-label" for="generatorBackground"><?php echo html_escape(app_line('generator_background')); ?></label>
						<input class="form-control" type="color" id="generatorBackground" name="background" value="<?php echo html_escape($style['background'] ?? '#ffffff'); ?>">
					</div>
					<div>
						<label class="form-label" for="generatorBarcodeColor"><?php echo html_escape(app_line('generator_barcode_color')); ?></label>
						<input class="form-control" type="color" id="generatorBarcodeColor" name="barcode_color" value="<?php echo html_escape($style['barcode_color'] ?? '#000000'); ?>">
					</div>
					<div class="tools-generator-style-font">
						<label class="form-label" for="generatorFont"><?php echo html_escape(app_line('generator_font')); ?></label>
						<select class="form-select" id="generatorFont" name="font">
							<?php foreach (($barcode_fonts ?? array()) as $font_key => $font_label): ?>
								<option value="<?php echo html_escape($font_key); ?>" <?php echo $font_key === $selected_font ? 'selected' : ''; ?>><?php echo html_escape($font_label); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
			</div>
			<div class="d-flex flex-wrap gap-2">
				<button type="submit" class="btn btn-primary" name="action" value="numbers">
					<?php echo html_escape(app_line('generator_numbers')); ?>
				</button>
				<button type="submit" class="btn btn-outline-primary" name="action" value="files">
					<?php echo html_escape(app_line('generator_files')); ?>
				</button>
			</div>
		</form>
		</div>
		<aside class="app-panel p-4 tools-generator-preview" aria-live="polite">
			<h2 class="h6 mb-3"><?php echo html_escape(app_line('generator_preview')); ?></h2>
			<div class="tools-generator-preview-frame">
				<img id="generatorPreviewImage" alt="" hidden>
			</div>
			<p class="text-muted small mt-3 mb-0 text-center" id="generatorPreviewStatus"><?php echo html_escape(app_line('generator_preview_empty')); ?></p>
		</aside>
	</div>
</div>
