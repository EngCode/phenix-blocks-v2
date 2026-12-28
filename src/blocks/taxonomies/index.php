<?php
/**
 * Phenix Blocks
 * @since Phenix WP 1.0
 * @return void
*/

if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;

//==== Block Render ====//
/**
 * Taxonomies block. Saved before PB-505 (no inner blocks): rendered as before by phenix_taxonomies_render_legacy(), with the
 * Card Template it saved ("_placeholder" when none was saved). Since PB-505 its Grid Row and Card are rendered in
 * $content (the Card repeats per term, phenix_taxonomies_cards()).
 * @since Phenix Blocks 1.0
 * @return string
*/
function phenix_taxonomies_render($block_attributes, $content, $block = null) {
    if (!$block || empty($block->parsed_block['innerBlocks'])) {
        if ($block) $block_attributes['template_part'] = $block->parsed_block['attrs']['template_part'] ?? '_placeholder';
        return phenix_taxonomies_render_legacy($block_attributes);
    }
    return $content;
}

//==== Term Query Arguments from the Attributes ====//
/**
 * The get_terms() arguments the block's query attribute may set, each cleaned by its type, or an empty list when the block may
 * not list the taxonomy. Block attributes come from Contributors, so everything else is left out. Empty terms and sub terms
 * are shown unless Hide Empty is on, and only the top level unless Sub Terms is on.
 * @since Phenix Blocks 2.0.1
 * @return array
*/
function phenix_taxonomies_clean($query) {
    $query = is_array($query) ? $query : array();
    if (!phenix_query_taxonomy_allowed($query['taxonomy'] ?? null)) return array();

    //===> Taxonomy, Empty Terms and Sub Terms <===//
    $args = array('taxonomy' => $query['taxonomy'], 'hide_empty' => !empty($query['hide_empty']), 'parent' => empty($query['withTerms']) ? 0 : '');
    if (!$args['hide_empty']) $args['hierarchical'] = true;

    //===> Order and Number <===//
    $order = is_string($query['order'] ?? null) ? strtoupper($query['order']) : '';
    if (in_array($order, array('ASC', 'DESC'), true)) $args['order'] = $order;
    if (in_array($query['orderby'] ?? null, array('name', 'id', 'count', 'slug', 'term_group', 'term_order'), true)) $args['orderby'] = $query['orderby'];
    if (is_scalar($query['number'] ?? null)) $args['number'] = absint($query['number']);

    //===> The Post Type Field: WordPress doesn't read it, filters of get_terms() may <===//
    if (is_string($query['post_type'] ?? null)) $args['post_type'] = sanitize_key($query['post_type']);

    return $args;
}

//==== The Terms of a Taxonomies Block ====//
/**
 * The terms of a Taxonomies block, read once per request with the arguments of phenix_taxonomies_clean(). With Current Post on (PB-520), only the terms of $post_id (the post in context, else the current post).
 * @since Phenix Blocks 2.0.0-alpha.2
 * @return WP_Term[]
*/
function phenix_taxonomies_terms($query, $post_id = 0) {
    static $runs = array();
    $current_post = is_array($query) && !empty($query['current_post']);
    $query = phenix_taxonomies_clean($query);
    if (!$query) return array();
    if ($current_post) {
        $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
        if (!$post_id) return array();
        $query['object_ids'] = $post_id;
    }

    $key = md5((string) wp_json_encode($query));
    if (isset($runs[$key])) return $runs[$key];
    $terms = get_terms($query);
    return $runs[$key] = (empty($terms) || is_wp_error($terms)) ? array() : $terms;
}

//==== The Card per Term ====//
/**
 * The terms of a Taxonomies block for its Card (phenix_card_render()): the Card Template per term (with the term as its
 * args, as before), or the Card's inner blocks per term with phenix/termId in context. No wrapper per term.
 * @since Phenix Blocks 2.0.0-alpha.2
 * @return string
*/
function phenix_taxonomies_cards($block) {
    $terms = phenix_taxonomies_terms($block->context['phenix/taxonomiesQuery'] ?? array(), $block->context['postId'] ?? 0);
    $template_part = phenix_blocks_template_slug($block->context['phenix/taxonomiesTemplatePart'] ?? '');

    $markup = '';
    foreach ($terms as $term) {
        if ($template_part !== '') {
            $term->cat_ID = $term->term_id;
            ob_start();
            get_template_part('template-parts/' . $template_part, null, $term);
            $markup .= ob_get_clean();
            continue;
        }
        $block_instance = $block->parsed_block;
        $block_instance['blockName'] = 'core/null';
        $markup .= (new WP_Block($block_instance, array('phenix/termId' => $term->term_id, 'phenix/taxonomy' => $term->taxonomy)))->render(array('dynamic' => false));
    }
    return $markup;
}

//==== Taxonomies Saved Before PB-505 ====//
/**
 * Taxonomies saved before PB-505 (no inner blocks): terms of a taxonomy, each rendered with a theme template part, inside
 * the grid or slider wrapper of the PHP options renderer. Kept as it was until no such block is left.
 * @since Phenix Blocks 1.0
 * @return string
*/
function phenix_taxonomies_render_legacy($block_attributes) {
    //===> Start Collecting Data <===//
    $markup = ''; ob_start();

    //===> Define Attributes <===//
    $slider_attrs = "";
    $grid_classes = "";

    //===> Render Options <===//
    $renderedProps = phenix_blocks_options_render($block_attributes, $slider_attrs, $grid_classes, true);

    //===> Get Rendered Attributes <===//
    $slider_attrs = $renderedProps["slider_attrs"]; 
    $grid_classes = $renderedProps["grid_classes"];

    //===> Only a Taxonomy the Block May List <===//
    $query = phenix_taxonomies_clean($block_attributes['query'] ?? array());
    if (!$query) { ob_end_clean(); return ''; }

    //===> Create New Query <===//
    $categories = get_terms($query);
    if (empty($categories) || is_wp_error($categories)) { ob_end_clean(); return ''; }
    $template_part = phenix_blocks_template_slug($block_attributes['template_part'] ?? '');

    //===> Grid Wrapper <===//
    if (!empty($block_attributes['isFlexbox']) || isset($block_attributes['flexbox']['slider']) && $block_attributes['flexbox']['slider']) { echo '<div class="'.esc_attr($grid_classes).'" '.$slider_attrs.'>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $slider_attrs is built with esc_attr()

    //===> Loop Through Categories <===//
    foreach ($categories as $category) :
        //===> Set Extra ID <===//
        $category->cat_ID = $category->term_id;
        //===> Get Template Part <===//
        get_template_part("template-parts/".$template_part, null, $category);
    endforeach;

    //===> End Grid Wrapper <===//
    if (!empty($block_attributes['isFlexbox']) || isset($block_attributes['flexbox']['slider']) && $block_attributes['flexbox']['slider']) { echo '</div>'; }

    //===> Stop Collecting Data <===//
    $blockOutput = ob_get_clean();
    $markup  .= $blockOutput;
    return "{$markup}";
}
