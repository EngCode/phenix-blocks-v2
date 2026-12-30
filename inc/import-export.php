<?php
/**
 * Phenix WP Optimization Functions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package WordPress
 * @subpackage Phenix_WP
 * @since Phenix WP 1.0
 * 
 * ========> Reference by Comments <=======
 ** - Create Posts from a Json File
 ** - Remove Posts
 ** - Extract Posts as JSON
*/

//===> Exit if accessed directly <===//
if (!defined('ABSPATH')) exit;

//====> Clean an Imported Text <====//
if (!function_exists('phenix_import_clean_text')) :
    /**
     * Clean one imported string, for every user: markup with wp_kses_post(), a web address with sanitize_url(), any other text with
     * sanitize_textarea_field(). Plain text comes back as it was: quotes, backslashes, percent codes, "<" as a sign, spaces at the ends.
     * @since Phenix Blocks 2.0.2
     * @return string
    */
    function phenix_import_clean_text($text) {
        //===> Valid UTF-8 without control characters (tabs and line breaks stay) <===//
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', wp_check_invalid_utf8((string) $text));

        //===> Markup: "<" followed by what starts a tag or a comment <===//
        if (preg_match('/<[a-z\/!?]/i', $text)) return wp_kses_post($text);

        //===> Script addresses, also split by line breaks: sanitize_url() empties them (data: is kept for images only) <===//
        $address = (string) preg_replace('/[\t\r\n]+/', '', trim($text));
        if (preg_match('/^(?:javascript|vbscript|data(?!:image\/(?:png|jpe?g|gif|webp|avif)[;,])):\S*$/i', $address)) return sanitize_url($address);

        //===> A web address of a protocol WordPress allows <===//
        if (preg_match('/^(?:([a-z][a-z0-9+.-]*):)?\/\/\S+$/i', $text, $found) && (empty($found[1]) || in_array(strtolower($found[1]), wp_allowed_protocols(), true))) return sanitize_url($text);

        //===> Plain text: sanitize_textarea_field() removes percent codes and trims, so "%", "<" and the spaces at the ends are set aside <===//
        if (!preg_match('/^(\s*)(.*?)(\s*)$/s', $text, $part)) return '';
        static $marks = null;
        if ($marks === null) $marks = array('%' => '{' . wp_generate_password(20, false) . '}', '<' => '{' . wp_generate_password(20, false) . '}');
        return $part[1] . strtr(sanitize_textarea_field(strtr($part[2], $marks)), array_flip($marks)) . $part[3];
    }
endif;

//====> Clean an Imported JSON Text <====//
if (!function_exists('phenix_import_clean_json')) :
    /**
     * Clean a string that holds a JSON list or object: decoded, every key and value cleaned, encoded again the way it was written
     * @since Phenix Blocks 2.0.2
     * @return string|null null when the string is not such JSON
    */
    function phenix_import_clean_json($text) {
        if (!preg_match('/^\s*[\[{]/', $text)) return null;
        $data = json_decode($text);
        if (!is_array($data) && !is_object($data)) return null;

        //===> Clean Every Value; objects stay objects, so {} never becomes [] <===//
        $walk = function ($value) use (&$walk) {
            if (is_array($value)) return array_map($walk, $value);
            if (is_object($value)) {
                $clean = new stdClass();
                foreach (get_object_vars($value) as $key => $item) { $clean->{sanitize_text_field((string) $key)} = $walk($item); }
                return $clean;
            }
            if (!is_string($value)) return $value;
            return is_serialized($value) ? maybe_serialize(phenix_import_clean_value($value)) : phenix_import_clean_value($value);
        };
        $clean = $walk($data);

        //===> Nothing to clean and no "<" in the text: the same characters, so long numbers and spacing stay <===//
        if (!str_contains($text, '<') && wp_json_encode($clean) === wp_json_encode($data)) return $text;

        //===> Encoded as it was written: slashes and other letters escaped or not <===//
        $flags = JSON_PRESERVE_ZERO_FRACTION;
        if (!str_contains($text, '\\/')) $flags |= JSON_UNESCAPED_SLASHES;
        if (preg_match('/[^\x00-\x7F]/', $text)) $flags |= JSON_UNESCAPED_UNICODE;
        if (preg_match('/^\s*[\[{]\r?\n/', $text)) $flags |= JSON_PRETTY_PRINT;
        return (string) wp_json_encode($clean, $flags);
    }
endif;

//====> Clean an Imported Custom Field Value <====//
if (!function_exists('phenix_import_clean_value')) :
    /**
     * Clean one imported custom field value, for every user (also with unfiltered_html): objects are never rebuilt, lists and JSON are
     * cleaned value by value, and each text by phenix_import_clean_text(). Numbers, true, false and null stay as they are.
     * @since Phenix Blocks 2.0.0-alpha.2
     * @return mixed
    */
    function phenix_import_clean_value($value) {
        if (is_string($value) && is_serialized($value)) $value = unserialize(trim($value), array('allowed_classes' => false)); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- no classes allowed
        //===> Serialized more than once: no reader may rebuild an object from what is left, so it is not imported <===//
        if (is_string($value) && is_serialized($value)) return null;
        //===> A serialized object comes back as __PHP_Incomplete_Class: left out <===//
        if (is_object($value) || is_resource($value)) return null;
        if (is_array($value)) {
            $clean = array();
            foreach ($value as $key => $item) { $clean[is_int($key) ? $key : sanitize_text_field($key)] = phenix_import_clean_value($item); }
            return $clean;
        }
        if (!is_string($value)) return $value;
        return phenix_import_clean_json($value) ?? phenix_import_clean_text($value);
    }
endif;

//====> Clean an Import File <====//
if (!function_exists('phenix_import_clean_posts')) :
    /**
     * The posts of an import file, with only the keys the import uses, each one cleaned: the type, title, content (block markup)
     * and custom fields. Anything else in the file is dropped here, right after it is decoded.
     * @since Phenix Blocks 2.0.1
     * @return array a list of array(post_type, post_title, post_content, post_meta or meta)
    */
    function phenix_import_clean_posts($data) {
        $posts = array();
        foreach (is_array($data) ? $data : array() as $item) {
            $item = is_array($item) ? $item : array();

            //===> Content: block markup, filtered by capability as WordPress core does when a post is saved: users with unfiltered_html
            //===> (administrators) may post any HTML in the editor too, everyone else gets wp_kses_post() <===//
            $content = isset($item['post_content']) && is_scalar($item['post_content']) ? wp_check_invalid_utf8((string) $item['post_content']) : '';
            if (!current_user_can('unfiltered_html')) $content = wp_kses_post($content);

            $post = array(
                'post_type'    => isset($item['post_type']) && is_string($item['post_type']) ? sanitize_key($item['post_type']) : '',
                'post_title'   => isset($item['post_title']) && is_scalar($item['post_title']) ? sanitize_text_field((string) $item['post_title']) : '',
                'post_content' => $content,
            );

            //===> Custom Fields: post_meta (each key holds a list of values), or meta in older files (one value per key) <===//
            $list = isset($item['post_meta']) && is_array($item['post_meta']) ? 'post_meta' : 'meta';
            if (isset($item[$list]) && is_array($item[$list])) {
                $post[$list] = array();
                foreach ($item[$list] as $key => $values) {
                    $post[$list][sanitize_text_field((string) $key)] = $list === 'post_meta' ? array_map('phenix_import_clean_value', (array) $values) : phenix_import_clean_value($values);
                }
            }
            $posts[] = $post;
        }
        return $posts;
    }
endif;

//====> Clean a Request About One Post Type <====//
if (!function_exists('phenix_posts_clean_request')) :
    /**
     * The request of the posts exporter and remover (decoded JSON): the post type name, and whether to delete for good
     * @since Phenix Blocks 2.0.1
     * @return array array(post_type, permanent)
    */
    function phenix_posts_clean_request($data) {
        $data = is_array($data) ? $data : array();
        return array(
            'post_type' => isset($data['post_type']) && is_string($data['post_type']) ? sanitize_key($data['post_type']) : '',
            'permanent' => isset($data['permanent']) && is_scalar($data['permanent']) && rest_sanitize_boolean($data['permanent']),
        );
    }
endif;

//====> Imported Custom Fields <====//
if (!function_exists('phenix_import_post_meta')) :
    /**
     * Save the custom fields of an imported post (cleaned by phenix_import_clean_posts()) that the user is allowed to edit
     * @since Phenix Blocks 2.0.0-alpha.2
     * @return void
    */
    function phenix_import_post_meta($post_id, $post_data) {
        //===> Exported files carry post_meta (each key holds a list of values); older files carry meta (one value per key) <===//
        $has_lists = isset($post_data['post_meta']) && is_array($post_data['post_meta']);
        $post_meta = $has_lists ? $post_data['post_meta'] : (isset($post_data['meta']) && is_array($post_data['meta']) ? $post_data['meta'] : array());

        foreach ($post_meta as $key => $values) {
            //===> Without the edit locks and the attachment IDs of the source site <===//
            $key = (string) $key;
            if ($key === '' || in_array($key, array('_edit_lock', '_edit_last', '_thumbnail_id'), true)) continue;

            //===> Protected keys (_name) are for site admins; the others need the right to edit that field <===//
            if (is_protected_meta($key, 'post') ? !current_user_can('manage_options') : !current_user_can('edit_post_meta', $post_id, $key)) continue;

            if (!$has_lists) { update_post_meta($post_id, $key, wp_slash($values)); continue; }
            foreach ((array) $values as $value) { add_post_meta($post_id, $key, wp_slash($value)); }
        }
    }
endif;

//====> Create Posts from a Json File <====//
if (!function_exists('phenix_import_posts')) :
    function phenix_import_posts() {
        //====> Clear output buffer to prevent unexpected output <====//
        if (ob_get_level()) ob_clean();

        //====> Verify capability <====//
        if (!current_user_can('import')) {
            wp_send_json_error(['message' => 'Insufficient permissions.']);
            return;
        }

        //====> Verify nonce <====//
        check_ajax_referer('wp_rest', '_ajax_nonce');

        //====> Check if data exists <====//
        if (!isset($_POST['posts_data'])) {
            wp_send_json_error(['message' => 'No data provided.']);
            return;
        }

        //====> Decode the JSON, and clean every value before anything reads it: post_type with sanitize_key(), post_title with
        //====> sanitize_text_field(), post_content with wp_kses_post() (without unfiltered_html), each custom field with
        //====> wp_kses_post(), sanitize_url() or sanitize_textarea_field(); other keys are dropped <====//
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON of block markup: cleaning the text before it is decoded would break it, phenix_import_clean_posts() cleans the decoded values
        $posts_json = is_string($_POST['posts_data']) ? wp_check_invalid_utf8(wp_unslash($_POST['posts_data'])) : '';
        $posts_data = phenix_import_clean_posts(json_decode($posts_json, true));

        //====> Check if JSON decoding was successful <====//
        if (!$posts_data) {
            wp_send_json_error(['message' => 'Invalid JSON data.']);
            return;
        }

        //====> Counters <====//
        $imported_posts = 0;
        $skipped_posts = 0;

        //====> Import posts into WordPress <====//
        foreach ($posts_data as $post_data) {
            //====> Post Type: it must exist, and the user must be allowed to publish it <====//
            $post_type = $post_data['post_type'];
            $type = $post_type !== '' ? get_post_type_object($post_type) : null;
            /**
             * Whether site admins may import posts of a type that is not registered (yet)
             * @since Phenix Blocks 2.0.0-alpha.2
            */
            $allowed = $type ? current_user_can($type->cap->create_posts) && current_user_can($type->cap->publish_posts)
                             : $post_type !== '' && current_user_can('manage_options') && apply_filters('phenix_import_unregistered_types', false);
            if (!$allowed) { $skipped_posts++; continue; }

            //====> Insert the post into WordPress and get the post ID <====//
            //===> wp_insert_post() unslashes its input: slash it so JSON escapes in block attributes survive <===//
            $post_id = wp_insert_post(wp_slash([
                'post_status'   => 'publish',
                'post_type'     => $post_type,
                'post_title'    => $post_data['post_title'],
                'post_content'  => $post_data['post_content'],
            ]), true);
            if (is_wp_error($post_id) || !$post_id) { $skipped_posts++; continue; }

            $imported_posts++;
            phenix_import_post_meta($post_id, $post_data);
        }

        //====> Send success response with imported count <====//
        wp_send_json_success(['message' => 'Posts imported successfully.', 'imported' => $imported_posts, 'skipped' => $skipped_posts]);
    }

    add_action('wp_ajax_phenix_import_posts', 'phenix_import_posts');
endif;

//====> Remove Posts <====//
if (!function_exists('phenix_posts_remover')) :
    /**
     * Data Manager: remove every post of one post type (admins only).
     * Posts go to the trash unless the admin asks for permanent deletion.
     * @since Phenix Blocks 1.0 (admins only and trash by default since 2.0.0-alpha.2)
     * @return void
    */
	function phenix_posts_remover() {
		//====> Clear output buffer to prevent unexpected output <====//
		if (ob_get_level()) ob_clean();

		//====> Verify nonce and capability: site admins only (authors have delete_posts) <====//
		check_ajax_referer('wp_rest', '_ajax_nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => 'Insufficient permissions.'], 403);
		}

		//====> Clean the request (a post type name and a yes or no), decode it, and clean each value: sanitize_key() and rest_sanitize_boolean() <====//
		$request_json = isset($_POST['data']) && is_string($_POST['data']) ? sanitize_text_field(wp_unslash($_POST['data'])) : '';
		$request   = phenix_posts_clean_request(json_decode($request_json, true));
		$post_type = $request['post_type'];
		if (!$post_type || !post_type_exists($post_type)) {
			wp_send_json_error(['message' => 'Invalid post type.'], 400);
		}
		$permanent = $request['permanent'];

		//===> Get All Posts <===//
		$query = new WP_Query([
			'post_type'      => $post_type,
			'posts_per_page' => -1, // Retrieve all posts
			'fields'         => 'ids' // Only get post IDs
		]);

		//===> Trash (default) or delete each post <===//
		$removed = 0;
		foreach ($query->posts as $post_id) {
			$done = $permanent ? wp_delete_post($post_id, true) : wp_trash_post($post_id);
			if ($done) $removed++;
		}

		//===> Result <===//
		wp_send_json_success([
			'message' => $permanent
				? sprintf("%d posts of type '%s' were deleted permanently.", $removed, $post_type)
				: sprintf("%d posts of type '%s' were moved to the trash.", $removed, $post_type),
			'removed' => $removed,
		]);
	}

    add_action('wp_ajax_phenix_posts_remover', 'phenix_posts_remover');
endif;

//====> Extract Posts as JSON <====//
if (!function_exists('phenix_posts_exporter')) :
    function phenix_posts_exporter($post_type = "post", $metaboxes = array(), $content = false) {
        //====> Clear output buffer to prevent unexpected output <====//
        if (ob_get_level()) ob_clean();

        //====> Verify capability <====//
        if (!current_user_can('export')) {
            wp_send_json_error(['message' => 'Insufficient permissions.']);
            return;
        }

        //====> Verify nonce <====//
        check_ajax_referer('wp_rest', '_ajax_nonce');

        //====> Check if data exists <====//
        if (!isset($_POST['data'])) {
            wp_send_json_error(['message' => 'No data provided.']);
            return;
        }

        //====> Clean the request (a post type name), decode it, and clean its values: sanitize_key() <====//
        $request_json = is_string($_POST['data']) ? sanitize_text_field(wp_unslash($_POST['data'])) : '';
        $request = phenix_posts_clean_request(json_decode($request_json, true));

        //===> Post Type: "all" means every public post type but attachments, as the exporter list shows them <===//
        $post_type = $request['post_type'];
        if ($post_type === 'all') {
            $post_type = array_values(array_diff(get_post_types(array('public' => true)), array('attachment')));
        } elseif (!$post_type || !post_type_exists($post_type)) {
            wp_send_json_error(['message' => 'Invalid post type.']);
            return;
        }

        //===> Get Options <===//
        $options = array(
            'posts_per_page' => -1,
            'post_type' => $post_type,
        );

        //===> Get Posts <===//
        $posts = get_posts($options);

        //===> Create Data Array <===//
        $export_data = array();

        //===> Loop through Posts <===//
        foreach ($posts as $post) {
            //===> Set up Post Data <===//
            $post_data = $post;

            //===> Add Featured Image URL <===//
            $post_data->post_thumbnail = get_the_post_thumbnail_url($post->ID, 'full');
            $post_data->post_excerpt = wp_strip_all_tags(get_the_excerpt($post->ID));
            $post_data->post_meta = get_post_meta($post->ID);

            //===> Add Post the Extractor <===//
            $export_data[] = $post_data;
        }

        //===> Success Message <===//
        wp_send_json_success($export_data);
    }

    //===> Export Posts <===//
    add_action('wp_ajax_phenix_posts_exporter', 'phenix_posts_exporter');
endif;