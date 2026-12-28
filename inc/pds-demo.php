<?php
/**
 * Phenix Blocks: demo content (Data Manager → Import/Export → Demo Content).
 * Adds a Services post type, sample services and posts with cover images, and the Home, About, Services, Contact and
 * Blog pages built from the Phenix patterns, and sets the front page. Everything it adds is marked, so Remove takes it away.
 *
 * @package Phenix Blocks
 */

defined('ABSPATH') || exit;

//===> Demo Content: Page Markup <===//
if (!function_exists('phenix_demo_pattern_content')) :
	/**
	 * The markup of a registered pattern, with the pattern references inside it replaced by their content
	 * @since Phenix Blocks 2.0.0
	 * @param string $slug pattern name
	 * @return string
	*/
	function phenix_demo_pattern_content($slug) {
		$registry = WP_Block_Patterns_Registry::get_instance();
		$pattern = $registry->get_registered($slug);
		if (!$pattern || empty($pattern['content'])) return '';

		return preg_replace_callback('/<!-- wp:pattern \{"slug":"([a-z0-9\/-]+)"\} \/-->/', function ($match) use ($registry) {
			$inner = $registry->get_registered($match[1]);
			return $inner ? $inner['content'] : '';
		}, $pattern['content']);
	}
endif;

//===> Demo Content: Cover Image <===//
if (!function_exists('phenix_demo_cover')) :
	/**
	 * Copies a cover from assets/img/patterns/ to the uploads folder and adds it to the Media Library
	 * @since Phenix Blocks 2.0.0
	 * @param string $file  file name in assets/img/patterns/
	 * @param string $title image title and alt text
	 * @return int attachment ID, 0 on failure
	*/
	function phenix_demo_cover($file, $title) {
		$source = PHENIX_BLOCKS_PATH . 'assets/img/patterns/' . $file;
		$uploads = wp_upload_dir();
		if (!file_exists($source) || !empty($uploads['error'])) return 0;

		$name = wp_unique_filename($uploads['path'], 'phenix-demo-' . $file);
		$target = trailingslashit($uploads['path']) . $name;
		if (!copy($source, $target)) return 0;

		$attachment = wp_insert_attachment(array(
			'post_title'     => $title,
			'post_mime_type' => 'image/svg+xml',
			'post_status'    => 'inherit',
			'guid'           => trailingslashit($uploads['url']) . $name,
		), $target);
		if (!$attachment || is_wp_error($attachment)) return 0;

		update_post_meta($attachment, '_wp_attachment_image_alt', $title);
		update_post_meta($attachment, '_phenix_demo', 1);
		return (int) $attachment;
	}
endif;

//===> Demo Content: Install <===//
if (!function_exists('phenix_demo_install')) :
	/**
	 * Adds the demo content; items that already exist (the Services type, pages with the same slug) are left as they are
	 * @since Phenix Blocks 2.0.0
	 * @return string result key for the admin notice
	*/
	function phenix_demo_install() {
		if (get_option('phenix_demo_content')) return 'exists';
		$created = array();

		//===> Services Post Type (Data Manager entry) <===//
		$types = (array) get_option('phenix_types', array());
		$names = array_map(function ($type) { return ((array) $type)['name'] ?? ''; }, $types);
		$added_type = false;
		if (!in_array('services', $names, true) && !post_type_exists('services')) {
			$types[] = array(
				'enable'         => true,
				'name'           => 'services',
				'label'          => __('Services', 'pds-blocks'),
				'label_singular' => __('Service', 'pds-blocks'),
				'menu_icon'      => 'admin-tools',
				'taxonomies'     => array(),
				'supports'       => array('title', 'editor', 'thumbnail', 'excerpt', 'page-attributes'),
				//===> The Services page lists them (an archive would take its /services/ address) <===//
				'has_archive'    => false,
			);
			update_option('phenix_types', $types);
			$added_type = true;
		}

		//===> Services <===//
		$services = array(
			array(__('Web Design', 'pds-blocks'), __('Page layouts, colour and type that match your brand and guide visitors to act.', 'pds-blocks'), 'service-design.svg'),
			array(__('Development', 'pds-blocks'), __('Block themes and plugins built on WordPress standards, tested on every screen size.', 'pds-blocks'), 'service-development.svg'),
			array(__('Search Basics', 'pds-blocks'), __('Clear page copy, structured headings and the basics search engines look for.', 'pds-blocks'), 'service-seo.svg'),
			array(__('Branding', 'pds-blocks'), __('A logo, colours and type that work on the site, in print and on social media.', 'pds-blocks'), 'service-branding.svg'),
			array(__('Support', 'pds-blocks'), __('Updates, backups and quick answers when your team needs a hand.', 'pds-blocks'), 'service-support.svg'),
			array(__('Strategy', 'pds-blocks'), __('A plan for the next twelve months, with the numbers to check it against.', 'pds-blocks'), 'service-strategy.svg'),
		);
		foreach ($services as $order => $service) {
			$created[] = phenix_demo_post('services', $service[0], $service[1], $service[2], $order);
		}

		//===> Posts <===//
		$posts = array(
			array(__('How to plan a small business website', 'pds-blocks'), __('Start with the pages your visitors need, then write the message for each one before you think about design.', 'pds-blocks'), 'blog-1.svg'),
			array(__('Writing page copy that people read', 'pds-blocks'), __('Short sentences, one idea per section and a clear next step: the basics that make a page work.', 'pds-blocks'), 'blog-2.svg'),
			array(__('A launch checklist for your new site', 'pds-blocks'), __('Forms, redirects, titles and a last look on a phone: what to check before you tell anyone the site is live.', 'pds-blocks'), 'blog-3.svg'),
		);
		foreach ($posts as $order => $post) {
			$created[] = phenix_demo_post('post', $post[0], $post[1], $post[2], $order);
		}

		//===> Pages <===//
		$pages = array(
			'home'     => array(__('Home', 'pds-blocks'), 'pds-blocks/page-home'),
			'about'    => array(__('About', 'pds-blocks'), 'pds-blocks/page-about'),
			'services' => array(__('Services', 'pds-blocks'), 'pds-blocks/demo-services'),
			'contact'  => array(__('Contact', 'pds-blocks'), 'pds-blocks/page-contact'),
			'blog'     => array(__('Blog', 'pds-blocks'), ''),
		);
		$page_ids = array();
		foreach ($pages as $slug => $page) {
			$existing = get_page_by_path($slug);
			if ($existing) { $page_ids[$slug] = $existing->ID; continue; }
			$id = wp_insert_post(wp_slash(array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page[0],
				'post_name'    => $slug,
				'post_content' => $page[1] ? phenix_demo_pattern_content($page[1]) : '',
				'meta_input'   => array('_phenix_demo' => 1),
			)));
			if ($id && !is_wp_error($id)) { $page_ids[$slug] = $id; $created[] = $id; }
		}

		//===> Block themes: pages without the title (their sections have their own heads) <===//
		$templates = wp_get_theme()->get_page_templates();
		if (isset($templates['page-wide'])) {
			foreach (array('home', 'about', 'services', 'contact') as $slug) {
				if (!empty($page_ids[$slug]) && get_post_meta($page_ids[$slug], '_phenix_demo', true)) update_post_meta($page_ids[$slug], '_wp_page_template', 'page-wide');
			}
		}

		//===> Front Page and Posts Page (the old values are kept for Remove) <===//
		$previous = array(
			'show_on_front'  => get_option('show_on_front'),
			'page_on_front'  => (int) get_option('page_on_front'),
			'page_for_posts' => (int) get_option('page_for_posts'),
		);
		if (!empty($page_ids['home'])) {
			update_option('show_on_front', 'page');
			update_option('page_on_front', $page_ids['home']);
		}
		if (!empty($page_ids['blog'])) update_option('page_for_posts', $page_ids['blog']);

		//===> The Services links work at once: WordPress rebuilds the rewrite rules on the next request <===//
		if ($added_type) delete_option('rewrite_rules');

		update_option('phenix_demo_content', array('items' => array_values(array_filter($created)), 'type' => $added_type, 'previous' => $previous), false);
		return 'installed';
	}
endif;

//===> Demo Content: One Post <===//
if (!function_exists('phenix_demo_post')) :
	/**
	 * Adds one demo post or service with an excerpt, a short body and a cover image
	 * @since Phenix Blocks 2.0.0
	 * @return int post ID, 0 on failure
	*/
	function phenix_demo_post($type, $title, $excerpt, $cover, $order) {
		$body = '<!-- wp:paragraph --><p>' . esc_html($excerpt) . '</p><!-- /wp:paragraph -->' . "\n\n" .
			'<!-- wp:paragraph --><p>' . esc_html__('This is demo content from Phenix Blocks. Edit it, or remove all the demo content from Data Manager → Import/Export.', 'pds-blocks') . '</p><!-- /wp:paragraph -->';

		$id = wp_insert_post(wp_slash(array(
			'post_type'    => $type,
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_excerpt' => $excerpt,
			'post_content' => $body,
			'menu_order'   => $order,
			'post_date'    => gmdate('Y-m-d H:i:s', time() - $order * DAY_IN_SECONDS),
			'meta_input'   => array('_phenix_demo' => 1),
		)));
		if (!$id || is_wp_error($id)) return 0;

		$image = phenix_demo_cover($cover, $title);
		if ($image) {
			set_post_thumbnail($id, $image);
			wp_update_post(array('ID' => $image, 'post_parent' => $id));
		}
		return (int) $id;
	}
endif;

//===> Demo Content: Remove <===//
if (!function_exists('phenix_demo_remove')) :
	/**
	 * Moves the demo posts and pages to the trash, deletes the demo cover images, removes the Services type the demo added and restores the front page settings
	 * @since Phenix Blocks 2.0.0
	 * @return string result key for the admin notice
	*/
	function phenix_demo_remove() {
		$demo = get_option('phenix_demo_content');
		if (!is_array($demo)) return 'none';

		//===> Posts and pages still marked as demo content go to the trash (the mark was _pds_demo up to 2.0.0) <===//
		foreach ((array) ($demo['items'] ?? array()) as $id) {
			if (get_post_meta($id, '_phenix_demo', true) || get_post_meta($id, '_pds_demo', true)) wp_trash_post($id);
		}

		//===> Demo cover images <===//
		$images = get_posts(array('post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => array('relation' => 'OR', array('key' => '_phenix_demo', 'value' => 1), array('key' => '_pds_demo', 'value' => 1)))); // phpcs:ignore WordPress.DB.SlowDBQuery -- runs once, on the admin's request
		foreach ($images as $image) wp_delete_attachment($image, true);

		//===> The Services type, when the demo added it <===//
		if (!empty($demo['type'])) {
			$types = array_values(array_filter((array) get_option('phenix_types', array()), function ($type) { return (((array) $type)['name'] ?? '') !== 'services'; }));
			update_option('phenix_types', $types);
		}

		//===> Front page settings <===//
		$previous = (array) ($demo['previous'] ?? array());
		if (isset($previous['show_on_front'])) update_option('show_on_front', $previous['show_on_front']);
		if (isset($previous['page_on_front'])) update_option('page_on_front', (int) $previous['page_on_front']);
		if (isset($previous['page_for_posts'])) update_option('page_for_posts', (int) $previous['page_for_posts']);

		if (!empty($demo['type'])) delete_option('rewrite_rules');
		delete_option('phenix_demo_content');
		return 'removed';
	}
endif;

//===> Demo Content: Request Handler <===//
if (!function_exists('phenix_demo_request')) :
	/**
	 * admin-post.php?action=phenix_demo_content&do=install|remove, from the Demo Content buttons (nonce and capabilities checked)
	 * @since Phenix Blocks 2.0.0
	 * @return void
	*/
	function phenix_demo_request() {
		if (!current_user_can('manage_options') || !current_user_can('import')) wp_die(esc_html__('You are not allowed to do this.', 'pds-blocks'), 403);
		check_admin_referer('phenix_demo_content');

		$action = isset($_GET['do']) ? sanitize_key(wp_unslash($_GET['do'])) : '';
		$result = $action === 'remove' ? phenix_demo_remove() : ($action === 'install' ? phenix_demo_install() : 'none');

		wp_safe_redirect(add_query_arg('phenix-demo', $result, admin_url('admin.php?page=phenix-data-collection')));
		exit;
	}

	add_action('admin_post_phenix_demo_content', 'phenix_demo_request');
endif;
