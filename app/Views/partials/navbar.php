<?php
$CI =& get_instance();
$nav_active = $nav_active ?? '';
$auth_user = $CI->auth->user();
$nav_item_visible = function ($item) use ($CI) {
	if ( ! empty($item['admin']) && ! $CI->auth->is_admin())
	{
		return FALSE;
	}

	if (isset($item['permission']) && ! $CI->auth->can($item['permission']))
	{
		return FALSE;
	}

	return TRUE;
};

$admin_children = array(
	'admin'               => array('label' => app_line('nav_accounts'), 'url' => site_url('admin')),
	'messages'            => array('label' => app_line('nav_messages'), 'url' => site_url('messages')),
	'locations'           => array('label' => app_line('nav_locations'), 'url' => site_url('locations')),
	'categories'          => array('label' => app_line('nav_categories'), 'url' => site_url('categories')),
);

$developer_children = array(
	'settings'            => array('label' => app_line('nav_settings'), 'url' => site_url('settings')),
	'templates'           => array('label' => app_line('nav_templates'), 'url' => site_url('templates')),
	'data_transfer'       => array('label' => app_line('nav_data_transfer'), 'url' => site_url('data_transfer')),
	'source_management'   => array('label' => app_line('nav_source_management'), 'url' => site_url('source_management')),
	'tools_data_patch'    => array('label' => app_line('nav_data_patch'), 'url' => site_url('data_patch')),
);

$production_children = array(
	'products'              => array('label' => app_line('nav_list_productions'), 'url' => site_url('products'), 'permission' => 'product.view'),
	'product_registration'  => array('label' => app_line('nav_register_products'), 'url' => site_url('product_registration')),
	'registration_data'     => array('label' => app_line('nav_manage_processing_data'), 'url' => site_url('registration_data'), 'admin' => TRUE),
);

$organization_children = array(
	'organizations'              => array('label' => app_line('nav_list_organizations'), 'url' => site_url('organizations'), 'permission' => 'organization.view'),
	'organization_registration'  => array('label' => app_line('nav_register_organizations'), 'url' => site_url('organization_registration'), 'permission' => 'organization.edit'),
);

$history_children = array(
	'history_products'       => array('label' => app_line('nav_products'), 'url' => site_url('history/products')),
	'history_organizations'  => array('label' => app_line('nav_organizations'), 'url' => site_url('history/organizations')),
	'history_statistics'     => array('label' => app_line('nav_statistics'), 'url' => site_url('history/statistics')),
	'products_archieve'      => array('label' => app_line('nav_products_archieve'), 'url' => site_url('products_archieve'), 'permission' => 'product.view'),
	'organization_archieve'  => array('label' => app_line('nav_organizations_archieve'), 'url' => site_url('organization_archieve'), 'permission' => 'organization.view'),
	'history_activity_log'   => array('label' => app_line('nav_activity_log'), 'url' => site_url('history/activity_log'), 'admin' => TRUE),
	'history_data_log'       => array('label' => app_line('nav_data_log'), 'url' => site_url('history/data_log'), 'admin' => TRUE),
);

$tools_children = array(
	'tools_verify_checksum'    => array('label' => app_line('nav_verify_checksum'), 'url' => site_url('tools/verify_checksum')),
	'tools_barcode_generator'  => array('label' => app_line('nav_barcode_generator'), 'url' => site_url('tools/barcode_generator')),
	'books_gtin_country_code'  => array('label' => app_line('nav_gtin_country_code'), 'url' => site_url('books/gtin_country_code')),
);

$production_active = isset($production_children[$nav_active]);
$organization_active = isset($organization_children[$nav_active]);
$history_active = isset($history_children[$nav_active]);
$tools_active = isset($tools_children[$nav_active]);
$developer_active = isset($developer_children[$nav_active]);
$admin_active = isset($admin_children[$nav_active]);
$show_admin = $CI->auth->is_admin();
$show_superadmin = $CI->auth->is_superadmin();
?>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar sticky-top">
	<div class="container-fluid px-4">
		<a class="navbar-brand fw-bold" href="<?php echo site_url('product_registration'); ?>">GTIN</a>
		<button
			class="navbar-toggler"
			type="button"
			data-mdb-collapse-init
			data-mdb-target="#mainNavbar"
			aria-controls="mainNavbar"
			aria-expanded="false"
			aria-label="<?php echo html_escape(app_line('nav_toggle')); ?>"
		>
			<i class="fas fa-bars"></i>
		</button>
		<div class="collapse navbar-collapse" id="mainNavbar">
			<ul class="navbar-nav ms-auto align-items-lg-center">
				
				<?php
					$show_productions = FALSE;
					foreach ($production_children as $item) {
						if ($nav_item_visible($item)) {
							$show_productions = TRUE;
							break;
						}
					}
				?>
				<?php if ($show_productions): ?>
				<li class="nav-item dropdown">
					<a
						class="nav-link dropdown-toggle<?php echo $production_active ? ' active fw-semibold' : ''; ?>"
						href="#"
						id="productionsDropdown"
						role="button"
						data-mdb-dropdown-init
						aria-expanded="false"
					><?php echo html_escape(app_line('nav_productions')); ?></a>
					<ul class="dropdown-menu dropdown-menu-dark app-dropdown" aria-labelledby="productionsDropdown">
						<?php foreach ($production_children as $key => $item): ?>
							<?php if ($nav_item_visible($item)): ?>
							<li>
								<a
									class="dropdown-item<?php echo ($nav_active === $key) ? ' active' : ''; ?>"
									href="<?php echo $item['url']; ?>"
								><?php echo html_escape($item['label']); ?></a>
							</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				</li>
				<?php endif; ?>
				<?php
					$show_organizations = FALSE;
					foreach ($organization_children as $item) {
						if ( ! isset($item['permission']) || $CI->auth->can($item['permission'])) {
							$show_organizations = TRUE;
							break;
						}
					}
				?>
				<?php if ($show_organizations): ?>
				<li class="nav-item dropdown">
					<a
						class="nav-link dropdown-toggle<?php echo $organization_active ? ' active fw-semibold' : ''; ?>"
						href="#"
						id="organizationsDropdown"
						role="button"
						data-mdb-dropdown-init
						aria-expanded="false"
					><?php echo html_escape(app_line('nav_organizations')); ?></a>
					<ul class="dropdown-menu dropdown-menu-dark app-dropdown" aria-labelledby="organizationsDropdown">
						<?php foreach ($organization_children as $key => $item): ?>
							<?php if ( ! isset($item['permission']) || $CI->auth->can($item['permission'])): ?>
							<li>
								<a
									class="dropdown-item<?php echo ($nav_active === $key) ? ' active' : ''; ?>"
									href="<?php echo $item['url']; ?>"
								><?php echo html_escape($item['label']); ?></a>
							</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				</li>
				<?php endif; ?>
				<li class="nav-item dropdown">
					<a
						class="nav-link dropdown-toggle<?php echo $history_active ? ' active fw-semibold' : ''; ?>"
						href="#"
						id="historyDropdown"
						role="button"
						data-mdb-dropdown-init
						aria-expanded="false"
					><?php echo html_escape(app_line('nav_history')); ?></a>
					<ul class="dropdown-menu dropdown-menu-dark app-dropdown" aria-labelledby="historyDropdown">
						<?php foreach ($history_children as $key => $item): ?>
							<?php
								$allowed = TRUE;
								if ( ! empty($item['admin']))
								{
									$allowed = $CI->auth->is_admin();
								}
								elseif (isset($item['permission']))
								{
									$allowed = $CI->auth->can($item['permission']);
								}
							?>
							<?php if ($allowed): ?>
							<li>
								<a
									class="dropdown-item<?php echo ($nav_active === $key) ? ' active' : ''; ?>"
									href="<?php echo $item['url']; ?>"
								><?php echo html_escape($item['label']); ?></a>
							</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				</li>
				<li class="nav-item dropdown">
					<a
						class="nav-link dropdown-toggle<?php echo $tools_active ? ' active fw-semibold' : ''; ?>"
						href="#"
						id="toolsDropdown"
						role="button"
						data-mdb-dropdown-init
						aria-expanded="false"
					><?php echo html_escape(app_line('nav_tools')); ?></a>
					<ul class="dropdown-menu dropdown-menu-dark app-dropdown" aria-labelledby="toolsDropdown">
						<?php foreach ($tools_children as $key => $item): ?>
							<li>
								<a
									class="dropdown-item<?php echo ($nav_active === $key) ? ' active' : ''; ?>"
									href="<?php echo $item['url']; ?>"
								><?php echo html_escape($item['label']); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				</li>
				<?php if ($show_superadmin): ?>
					<li class="nav-item dropdown">
						<a
							class="nav-link dropdown-toggle<?php echo $developer_active ? ' active fw-semibold' : ''; ?>"
							href="#"
							id="developerDropdown"
							role="button"
							data-mdb-dropdown-init
							aria-expanded="false"
						><?php echo html_escape(app_line('nav_developer')); ?></a>
						<ul class="dropdown-menu dropdown-menu-dark app-dropdown" aria-labelledby="developerDropdown">
							<?php foreach ($developer_children as $key => $item): ?>
								<li>
									<a
										class="dropdown-item<?php echo ($nav_active === $key) ? ' active' : ''; ?>"
										href="<?php echo $item['url']; ?>"
									><?php echo html_escape($item['label']); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
					</li>
				<?php endif; ?>
				<?php if ($show_admin): ?>
					<li class="nav-item dropdown">
						<a
							class="nav-link dropdown-toggle<?php echo $admin_active ? ' active fw-semibold' : ''; ?>"
							href="#"
							id="adminDropdown"
							role="button"
							data-mdb-dropdown-init
							aria-expanded="false"
						><?php echo html_escape(app_line('nav_admin')); ?></a>
						<ul class="dropdown-menu dropdown-menu-dark app-dropdown" aria-labelledby="adminDropdown">
							<?php foreach ($admin_children as $key => $item): ?>
								<li>
									<a
										class="dropdown-item<?php echo ($nav_active === $key) ? ' active' : ''; ?>"
										href="<?php echo $item['url']; ?>"
									><?php echo html_escape($item['label']); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
					</li>
				<?php endif; ?>
				<?php $this->load->view('partials/language_switcher'); ?>
				<li class="nav-item dropdown ms-lg-2">
					<a
						class="nav-link dropdown-toggle"
						href="#"
						id="userDropdown"
						role="button"
						data-mdb-dropdown-init
						aria-expanded="false"
					>
						<i class="fas fa-user-circle me-1"></i><?php echo html_escape($auth_user['full_name']); ?>
					</a>
					<ul class="dropdown-menu dropdown-menu-dark app-dropdown dropdown-menu-end" aria-labelledby="userDropdown">
						<li><span class="dropdown-item-text text-muted small"><?php echo html_escape($auth_user['username']); ?></span></li>
						<li><hr class="dropdown-divider border-secondary"></li>
						<li>
							<a class="dropdown-item<?php echo ($nav_active === 'account_password') ? ' active' : ''; ?>" href="<?php echo site_url('account/password'); ?>">
								<i class="fas fa-key me-2"></i><?php echo html_escape(app_line('nav_update_password')); ?>
							</a>
						</li>
						<li><hr class="dropdown-divider border-secondary"></li>
						<li><a class="dropdown-item" href="<?php echo site_url('login/logout'); ?>"><i class="fas fa-right-from-bracket me-2"></i><?php echo html_escape(app_line('nav_logout')); ?></a></li>
					</ul>
				</li>
			</ul>
		</div>
	</div>
</nav>
