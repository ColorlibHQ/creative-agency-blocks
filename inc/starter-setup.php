<?php
/** Starter setup adapter. All changes happen on explicit import. */
defined( 'ABSPATH' ) || exit;

const CREATIVE_AGENCY_SETUP_OPTION          = CREATIVE_AGENCY_SETUP_FLAG;
const CREATIVE_AGENCY_OFFER_OPTION          = 'creative_agency_starter_offer';
const CREATIVE_AGENCY_STARTER_EXTRA_OPTIONS = array();
const CREATIVE_AGENCY_STARTER_DELETE_CHECKS = array( 'page', 'property', 'south_agent' );

function creative_agency_starter_missing_requirement( $site ) {
	return false;
}

function creative_agency_starter_variation( $site ) {
	return creative_agency_compose_variation( $site['colors'], $site['type'] );
}

function creative_agency_starter_preview_notice() {
	return __( 'Preview only. Links and forms are disabled. Nothing has been saved.', 'creative-agency' );
}

function creative_agency_can_build() {
	return current_user_can( 'edit_theme_options' ) && current_user_can( 'manage_options' ) && current_user_can( 'publish_pages' );
}

function creative_agency_starter_assets() {
	wp_enqueue_style( 'creative-agency-starter', get_parent_theme_file_uri( 'assets/starter.css' ), array(), CREATIVE_AGENCY_VERSION );
}

function creative_agency_starter_stylesheet() {
	if ( get_option( CREATIVE_AGENCY_STARTER_OPTION ) ) {
		creative_agency_starter_assets();
	}
}
add_action( 'wp_enqueue_scripts', 'creative_agency_starter_stylesheet', 30 );
add_action( 'enqueue_block_assets', 'creative_agency_starter_stylesheet', 30 );

/** Read a single plain-text value even if a malformed form submitted arrays. */
function creative_agency_starter_field( $values, $name, $fallback = '' ) {
	return isset( $values[ $name ] ) && is_string( $values[ $name ] ) && '' !== trim( $values[ $name ] )
		? sanitize_text_field( $values[ $name ] ) : $fallback;
}

function creative_agency_prepare_starter_choices( $site, $brand ) {
	// No pattern expansion, disk reads or registration on ordinary front-end requests.
	creative_agency_register_starter_sections();
	$pages = creative_agency_prepare_starter( $site );
	if ( is_wp_error( $pages ) ) {
		return $pages;
	}
	$site['one_page'] = 'one' === ( $brand['layout'] ?? '' );
	if ( $site['one_page'] && ! $site['pages'] ) {
		return new WP_Error( 'creative_agency_pages', __( 'This starter has no supporting sections.', 'creative-agency' ) );
	}
	// An off-site action is optional. The local enquiry page stays in navigation.
	$site['cta']      = creative_agency_starter_field( $brand, 'cta', $site['cta'] );
	$site['headline'] = creative_agency_starter_field( $brand, 'headline', $site['headline'] );
	$site['summary']  = creative_agency_starter_field( $brand, 'summary', $site['summary'] );
	$site['url']      = esc_url_raw( creative_agency_starter_field( $brand, 'url' ), array( 'https', 'http' ) );
	if ( ! empty( $brand['url'] ) && ( ! $site['url'] || ! wp_parse_url( $site['url'], PHP_URL_HOST ) ) ) {
		return new WP_Error( 'creative_agency_destination', __( 'Enter a complete web address or leave the action URL empty.', 'creative-agency' ) );
	}
	foreach ( array( 'colors', 'type' ) as $part ) {
		$name = creative_agency_starter_field( $brand, $part );
		if ( $name && isset( creative_agency_starter_styles( $part )[ $name ] ) ) {
			$site[ $part ] = $name;
		}
	}
	foreach ( $site['items'] as $i => $item ) {
		$site['items'][ $i ][0] = creative_agency_starter_field( $brand, 'item' . $i, $item[0] );
		$site['items'][ $i ][1] = creative_agency_starter_field( $brand, 'detail' . $i, $item[1] );
	}
	$site['anchors'] = array_map( static function ( $page ) {
		return $page['title'];
	}, $site['pages'] );
	foreach ( $pages as $key => $unused ) {
		$content = creative_agency_starter_section( $site, $key );
		$pages[ $key ] = creative_agency_lock_starter_sections( $content );
	}
	if ( $site['one_page'] ) {
		$pages = array( 'home' => implode( "\n\n", $pages ) );
	}
	return array( 'site' => $site, 'pages' => $pages );
}

function creative_agency_starter_styles( $part ) {
	$folder = 'colors' === $part ? 'colors' : 'typography';
	$styles = array();
	foreach ( (array) glob( get_parent_theme_file_path( 'styles/' . $folder . '/*.json' ) ) as $file ) {
		$data = wp_json_file_decode( $file, array( 'associative' => true ) );
		if ( isset( $data['title'] ) ) {
			$styles[ basename( $file, '.json' ) ] = $data['title'];
		}
	}
	return $styles;
}

function creative_agency_starter_save_brand( $brand, $draft ) {
	$title = creative_agency_starter_field( $brand, 'title' );
	if ( $title ) {
		update_option( 'blogname', $title );
	}
	if ( ! empty( $brand['logo'] ) ) {
		$logo = absint( $brand['logo'] );
		if ( ! wp_attachment_is_image( $logo ) || ! current_user_can( 'edit_post', $logo ) ) {
			return new WP_Error( 'creative_agency_logo', __( 'Choose an image you can edit in the Media Library.', 'creative-agency' ) );
		}
		set_theme_mod( 'custom_logo', $logo );
	}
	return true;
}

function creative_agency_starter_destination( $role, $created ) {
	if ( isset( $created[ $role ] ) ) {
		return get_permalink( $created[ $role ] );
	}
	return home_url( '/#cl-' . $role );
}

function creative_agency_starter_resolve( $markup, $site, $created ) {
	foreach ( array( 'action' => 'contact', 'catalog' => 'catalog', 'story' => 'story' ) as $token => $role ) {
		$url = 'action' === $token && $site['url'] ? $site['url'] : creative_agency_starter_destination( $role, $created );
		$markup = str_replace( 'href="#cl-' . $token . '"', 'href="' . esc_url( $url ) . '"', $markup );
	}
	return $markup;
}

function creative_agency_starter_menu_items( $site, $created ) {
	$items = '';
	foreach ( $site['anchors'] as $role => $label ) {
		$link = array( 'label' => $label, 'url' => creative_agency_starter_destination( $role, $created ) );
		if ( isset( $created[ $role ] ) ) {
			$link += array( 'id' => $created[ $role ], 'kind' => 'post-type', 'type' => 'page' );
		}
		$items .= '<!-- wp:navigation-link ' . serialize_block_attributes( $link ) . ' /-->';
	}
	return $items;
}

function creative_agency_build_starter_site( $slug, $site, $pages ) {
	$ids = array();
	foreach ( $pages as $role => $content ) {
		$title = 'home' === $role ? $site['title'] : $site['pages'][ $role ]['title'];
		$id = wp_insert_post( wp_slash( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => $title,
			'post_content'   => $content,
			'page_template'  => 'page-no-title',
			'comment_status' => 'closed',
		) ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$ids[ $role ] = $id;
	}
	foreach ( $ids as $role => $id ) {
		$markup = creative_agency_starter_resolve( $pages[ $role ], $site, $ids );
		if ( $markup !== $pages[ $role ] ) {
			$result = wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $markup ) ), true );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
	}
	$nav = wp_insert_post( array(
		'post_type'    => 'wp_navigation',
		'post_status'  => 'publish',
		'post_title'   => $site['title'],
		'post_content' => wp_slash( creative_agency_starter_menu_items( $site, $ids ) ),
	), true );
	if ( is_wp_error( $nav ) ) {
		return $nav;
	}
	update_option( CREATIVE_AGENCY_STARTER_NAV_OPTION, $nav );
	$result = creative_agency_apply_starter_styles( $site );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	foreach ( array( 'header' => __( 'Header', 'creative-agency' ), 'footer' => __( 'Footer', 'creative-agency' ) ) as $role => $title ) {
		$content = creative_agency_starter_resolve( creative_agency_starter_section( $site, $role ), $site, $ids );
		$content = str_replace( '{"overlayMenu":"mobile"}', serialize_block_attributes( array( 'overlayMenu' => 'mobile', 'ref' => $nav ) ), $content );
		$result = creative_agency_save_part( $role, $title, $content );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
	}
	$state = array( 'slug' => $slug, 'pages' => $ids, 'items' => $site['items'] );
	update_option( CREATIVE_AGENCY_STARTER_OPTION, $state );
	update_option( CREATIVE_AGENCY_SETUP_OPTION, 'starter' );
	update_option( 'page_on_front', $ids['home'] );
	update_option( 'show_on_front', 'page' );
	if ( get_option( CREATIVE_AGENCY_STARTER_OPTION ) !== $state || (int) get_option( 'page_on_front' ) !== $ids['home'] ||
		'page' !== get_option( 'show_on_front' ) || (int) get_option( CREATIVE_AGENCY_STARTER_NAV_OPTION ) !== $nav ) {
		return new WP_Error( 'creative_agency_settings', __( 'Could not save your starter settings.', 'creative-agency' ) );
	}
	return $ids;
}

/** Keep form choices in sync with native heading edits on the catalog page. */
function creative_agency_starter_item_names() {
	$active = get_option( CREATIVE_AGENCY_STARTER_OPTION, array() );
	if ( ! empty( $active['preview'] ) ) {
		return array_column( $active['items'], 0 );
	}
	if ( empty( $active['pages'] ) ) {
		return array();
	}
	$id = $active['pages']['catalog'] ?? $active['pages']['home'];
	$page = get_post( $id );
	if ( ! $page || 'publish' !== $page->post_status || $page->post_password ) {
		return array();
	}
	$names = array();
	$walk = static function ( $blocks ) use ( &$walk, &$names ) {
		foreach ( $blocks as $block ) {
			if ( 'core/heading' === $block['blockName'] && in_array( 'cl-item', explode( ' ', $block['attrs']['className'] ?? '' ), true ) ) {
				$name = sanitize_text_field( html_entity_decode( wp_strip_all_tags( $block['innerHTML'] ), ENT_QUOTES, 'UTF-8' ) );
				if ( '' !== $name ) {
					$names[] = $name;
				}
			}
			if ( $block['innerBlocks'] ) {
				$walk( $block['innerBlocks'] );
			}
		}
	};
	$walk( parse_blocks( $page->post_content ) );
	return $names;
}


/** The unrelated directory theme with this slug must never replace this block edition. */
function creative_agency_guard_theme_package( $value ) {
	if ( ! is_object( $value ) || empty( $value->response['creative-agency']['package'] ) ) {
		return $value;
	}
	$theme = wp_get_theme( 'creative-agency' );
	if ( CREATIVE_AGENCY_UPDATE_ENDPOINT !== $theme->get( 'UpdateURI' ) ) {
		return $value;
	}
	$host = wp_parse_url( $value->response['creative-agency']['package'], PHP_URL_HOST );
	if ( 'downloads.wordpress.org' === strtolower( (string) $host ) ) {
		unset( $value->response['creative-agency'] );
	}
	return $value;
}
add_filter( 'site_transient_update_themes', 'creative_agency_guard_theme_package' );

function creative_agency_starter_samples_for_import( $slug, $site ) {
	return array();
}

function creative_agency_add_samples( $rows, &$new ) {
	return true;
}
