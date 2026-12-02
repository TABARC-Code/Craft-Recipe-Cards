<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class CRC_Renderer {
	private const CACHE_GROUP = 'crc';

	public function register(): void {
		add_shortcode( 'craft_recipe', array( $this, 'shortcode' ) );
		add_shortcode( 'craft_recipe_submit', array( $this, 'submission_shortcode' ) );
		add_shortcode( 'craft_recipe_link', array( $this, 'link_card_shortcode' ) );
		add_filter( 'the_content', array( $this, 'maybe_append_to_cpt' ) );
	}

	public function shortcode( $atts = array() ): string {
		$atts = shortcode_atts( array( 'id' => 0, 'print' => 0 ), is_array( $atts ) ? $atts : array(), 'craft_recipe' );
		$id = (int) $atts['id'];
		if ( $id <= 0 ) { return ''; }
		return $this->render_card( $id, 1 === (int) $atts['print'] );
	}

	/**
	 * [craft_recipe_link id="123" text="View recipe" image="1"]: a compact teaser card for blog posts
	 * that links through to the recipe page.
	 */
	public function link_card_shortcode( $atts = array() ): string {
		$atts = shortcode_atts( array( 'id' => 0, 'text' => '', 'image' => 1 ), is_array( $atts ) ? $atts : array(), 'craft_recipe_link' );
		$post = get_post( absint( $atts['id'] ) );
		if ( ! $post || CRC_CPT::CPT !== $post->post_type ) { return ''; }
		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post->ID ) ) { return ''; }

		// Password-protected recipes still get a link, but nothing from inside them is shown.
		$locked      = post_password_required( $post );
		$subject     = $locked ? '' : (string) get_post_meta( $post->ID, CRC_Meta::META_SUBJECT, true );
		$size       = $locked ? '' : (string) get_post_meta( $post->ID, CRC_Meta::META_SIZE, true );
		$materials      = $locked ? array() : get_post_meta( $post->ID, CRC_Meta::META_MATERIALS, true );
		$steps       = $locked ? array() : get_post_meta( $post->ID, CRC_Meta::META_STEPS, true );
		$materials      = is_array( $materials ) ? $materials : array();
		$steps       = is_array( $steps ) ? $steps : array();
		$button_text = '' !== trim( (string) $atts['text'] ) ? sanitize_text_field( (string) $atts['text'] ) : __( 'View recipe', 'craft-recipe-cards' );

		$swatches = array();
		foreach ( $materials as $material ) {
			if ( ! is_array( $material ) || count( $swatches ) >= 8 ) { continue; }
			$hex = strtolower( trim( (string) ( $material['hex'] ?? '' ) ) );
			if ( '' === $hex ) {
				$lib_id = absint( (string) ( $material['library_id'] ?? '' ) );
				$hex    = $lib_id > 0 ? strtolower( trim( (string) get_post_meta( $lib_id, '_crc_material_hex', true ) ) ) : '';
			}
			if ( preg_match( '/^#[0-9a-f]{6}$/D', $hex ) ) { $swatches[] = $hex; }
		}

		$schema  = new CRC_Schema();
		$minutes = 0;
		foreach ( $steps as $step ) {
			if ( is_array( $step ) ) { $minutes += $schema->minutes_from_text( (string) ( $step['time'] ?? '' ) ) + $schema->minutes_from_text( (string) ( $step['wait'] ?? '' ) ); }
		}

		$excerpt = '';
		if ( ! $locked ) {
			$source  = '' !== trim( (string) $post->post_excerpt ) ? (string) $post->post_excerpt : strip_shortcodes( (string) $post->post_content );
			$excerpt = wp_trim_words( wp_strip_all_tags( $source ), 24 );
		}

		$image_html = '';
		if ( ! $locked && 1 === (int) $atts['image'] ) {
			$image_html = get_the_post_thumbnail( $post, 'medium_large', array( 'class' => 'crc-link-card__img', 'loading' => 'lazy' ) );
			if ( '' === $image_html ) {
				foreach ( $steps as $step ) {
					$media_id = is_array( $step ) ? absint( (string) ( $step['media_id'] ?? '' ) ) : 0;
					if ( $media_id > 0 ) {
						$image_html = wp_get_attachment_image( $media_id, 'medium_large', false, array( 'class' => 'crc-link-card__img', 'loading' => 'lazy' ) );
						if ( '' !== $image_html ) { break; }
					}
				}
			}
		}

		$material_count = count( $materials );
		$step_count  = count( $steps );

		// Craft label and yield come from the recipe itself, so a soap card doesn't announce itself as something else.
		$craft_type  = CRC_Crafts::normalise_type( (string) get_post_meta( $post->ID, CRC_Meta::META_CRAFT, true ) );
		$craft_cfg   = CRC_Crafts::type( $craft_type );
		$craft_label = (string) ( $craft_cfg['label'] ?? '' );
		$yield_text  = '';
		if ( ! $locked ) {
			$batch_size = (int) get_post_meta( $post->ID, CRC_Meta::META_BATCH_SIZE, true );
			$yield_unit = trim( (string) get_post_meta( $post->ID, CRC_Meta::META_YIELD_LABEL, true ) );
			if ( $batch_size > 0 ) {
				$yield_text = sprintf( __( 'makes %1$d %2$s', 'craft-recipe-cards' ), $batch_size, '' !== $yield_unit ? $yield_unit : __( 'batches', 'craft-recipe-cards' ) );
			}
		}
		$template    = $this->resolve_template( 'link-card.php' );

		ob_start();
		if ( $template && file_exists( $template ) ) {
			include $template;
		} else {
			echo '<a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a>';
		}
		return (string) ob_get_clean();
	}

	public function maybe_append_to_cpt( string $content ): string {
		if ( ! is_singular( CRC_CPT::CPT ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
		$post_id = (int) get_the_ID();
		if ( $post_id <= 0 ) { return $content; }
		if ( has_shortcode( $content, 'craft_recipe' ) ) { return $content; }
		return $content . $this->render_card( $post_id, false );
	}

	public function render_card( int $post_id, bool $print ): string {
		$post = get_post( $post_id );
		if ( ! $post || CRC_CPT::CPT !== $post->post_type ) { return ''; }
		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post_id ) ) { return ''; }
		if ( post_password_required( $post ) ) { return ''; }
		// Output differs for logged-in users (library material names and preferred brand), so only cache the anonymous version.
		$use_cache = ! is_user_logged_in();
		$key = ( $print ? 'print:' : 'card:' ) . $post_id . ':' . CRC_Plugin::cache_salt();
		$hit = $use_cache ? wp_cache_get( $key, self::CACHE_GROUP ) : false;
		if ( is_string( $hit ) && '' !== $hit ) { return $hit; }
		$subject = (string) get_post_meta( $post_id, CRC_Meta::META_SUBJECT, true );
		$size   = (string) get_post_meta( $post_id, CRC_Meta::META_SIZE, true );
		$materials  = get_post_meta( $post_id, CRC_Meta::META_MATERIALS, true );
		$steps   = get_post_meta( $post_id, CRC_Meta::META_STEPS, true );
		if ( ! is_array( $materials ) ) { $materials = array(); }
		if ( ! is_array( $steps ) )  { $steps = array(); }

		$template = $this->resolve_template( $print ? 'print.php' : 'card.php' );
		ob_start();
		$schema = ( new CRC_Schema() )->build_howto_schema( $post, $subject, $size, $materials, $steps );
		if ( $template && file_exists( $template ) ) {
			include $template;
		} else {
			echo $this->fallback_render( $post, $subject, $size, $materials, $steps, $schema, $print ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		$html = (string) ob_get_clean();
		if ( $use_cache && '' !== $html ) { wp_cache_set( $key, $html, self::CACHE_GROUP, 5 * MINUTE_IN_SECONDS ); }
		return $html;
	}

	private function resolve_template( string $name ): string {
		$theme_path = trailingslashit( get_stylesheet_directory() ) . 'crc/' . $name;
		$plugin_path = CRC_DIR . 'templates/' . $name;
		$path = file_exists( $theme_path ) ? $theme_path : $plugin_path;
		return (string) apply_filters( 'crc_template_path', $path, $name );
	}

	public function submission_shortcode(): string {
		$message = '';
		$error = '';
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['crc_submit_recipe_nonce'] ) ) {
			$submitted = sanitize_text_field( wp_unslash( (string) $_POST['crc_submit_recipe_nonce'] ) );
			// Logged-in users get a real nonce. Visitors get a signed token that survives page caching.
			$valid = is_user_logged_in() ? (bool) wp_verify_nonce( $submitted, 'crc_submit_recipe' ) : CRC_Token::verify( $submitted );
			if ( ! $valid ) {
				$error = __( 'This form has expired. Please reload the page and send it again.', 'craft-recipe-cards' );
			} elseif ( ! empty( $_POST['crc_submit_website'] ) ) {
				// Honeypot field was filled in: treat as a bot and pretend it worked.
				$message = __( 'Submission received. It will appear once it has been moderated.', 'craft-recipe-cards' );
			} else {
				$result = $this->handle_submission();
				if ( is_wp_error( $result ) ) {
					$error = $result->get_error_message();
				} else {
					$message = __( 'Submission received. It will appear once it has been moderated.', 'craft-recipe-cards' );
				}
			}
		}

		ob_start();
		?>
		<div class="crc-submission-form">
			<?php if ( $message ) : ?><div class="notice notice-success"><p><?php echo esc_html( $message ); ?></p></div><?php endif; ?>
			<?php if ( $error ) : ?><div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div><?php endif; ?>
			<form method="post">
				<?php if ( is_user_logged_in() ) : wp_nonce_field( 'crc_submit_recipe', 'crc_submit_recipe_nonce' ); else : ?>
					<input type="hidden" name="crc_submit_recipe_nonce" value="<?php echo esc_attr( CRC_Token::create() ); ?>" />
				<?php endif; ?>
				<p style="position:absolute;left:-9999px;" aria-hidden="true"><label><?php esc_html_e( 'Leave this field empty', 'craft-recipe-cards' ); ?> <input type="text" name="crc_submit_website" tabindex="-1" autocomplete="off"></label></p>
				<p><label for="crc_submit_title"><strong><?php esc_html_e( 'Recipe title', 'craft-recipe-cards' ); ?></strong></label><br><input class="widefat" type="text" id="crc_submit_title" name="crc_submit_title" required></p>
				<p><label for="crc_submit_craft"><strong><?php esc_html_e( 'Craft', 'craft-recipe-cards' ); ?></strong></label><br>
					<select id="crc_submit_craft" name="crc_submit_craft">
						<?php foreach ( CRC_Crafts::types() as $key => $cfg ) : ?>
							<option value="<?php echo esc_attr( (string) $key ); ?>"><?php echo esc_html( (string) $cfg['label'] ); ?></option>
						<?php endforeach; ?>
					</select></p>
				<p><label for="crc_submit_subject"><strong><?php esc_html_e( 'What you made', 'craft-recipe-cards' ); ?></strong></label><br><input class="widefat" type="text" id="crc_submit_subject" name="crc_submit_subject"></p>
				<p><label for="crc_submit_size"><strong><?php esc_html_e( 'Size or dimensions', 'craft-recipe-cards' ); ?></strong></label><br><input class="widefat" type="text" id="crc_submit_size" name="crc_submit_size"></p>
				<p><label for="crc_submit_materials"><strong><?php esc_html_e( 'Materials', 'craft-recipe-cards' ); ?></strong></label><br><textarea class="widefat" rows="6" id="crc_submit_materials" name="crc_submit_materials" placeholder="<?php esc_attr_e( 'One per line: Name | Amount | Unit | Notes. Example: Epoxy resin | 100 | g | Part A', 'craft-recipe-cards' ); ?>"></textarea></p>
				<p><label for="crc_submit_steps"><strong><?php esc_html_e( 'Steps', 'craft-recipe-cards' ); ?></strong></label><br><textarea class="widefat" rows="8" id="crc_submit_steps" name="crc_submit_steps" placeholder="<?php esc_attr_e( 'One per line. Example: Pour | Pour slowly and pop bubbles with a heat gun.', 'craft-recipe-cards' ); ?>"></textarea></p>
				<p><label for="crc_submit_safety"><strong><?php esc_html_e( 'Safety notes', 'craft-recipe-cards' ); ?></strong></label><br><textarea class="widefat" rows="3" id="crc_submit_safety" name="crc_submit_safety" maxlength="1500"></textarea><span class="description"><?php esc_html_e( 'Anything readers should know before they copy this. Links are not accepted in submissions.', 'craft-recipe-cards' ); ?></span></p>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Submit recipe', 'craft-recipe-cards' ); ?></button></p>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	private function handle_submission() {
		$title = isset( $_POST['crc_submit_title'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['crc_submit_title'] ) ) : '';
		$title = function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 200 ) : substr( $title, 0, 200 );
		if ( '' === $title ) { return new \WP_Error( 'crc_submit_title', __( 'Title is required.', 'craft-recipe-cards' ) ); }

		// Public form: allow a handful of submissions per address per hour.
		$ip         = $this->client_ip();
		$limit_key  = 'crc_sub_' . wp_hash( $ip );
		$limit_used = (int) get_transient( $limit_key );
		$limited    = ! current_user_can( 'manage_options' );
		if ( $limited && $limit_used >= 5 ) {
			return new \WP_Error( 'crc_submit_limit', __( 'Too many submissions from this address. Please try again later.', 'craft-recipe-cards' ) );
		}

		// A global ceiling as well, so a crowd of different addresses can't bury the moderation queue.
		$max_pending = (int) apply_filters( 'crc_max_pending_submissions', 200 );
		$pending     = wp_count_posts( CRC_CPT::CPT );
		if ( $limited && $max_pending > 0 && isset( $pending->pending ) && (int) $pending->pending >= $max_pending ) {
			return new \WP_Error( 'crc_submit_full', __( 'Submissions are paused while the moderation queue is cleared. Please try again later.', 'craft-recipe-cards' ) );
		}

		$post_id = wp_insert_post( array(
			'post_type' => CRC_CPT::CPT,
			'post_status' => 'pending',
			'post_title' => $title,
		), true );
		if ( is_wp_error( $post_id ) ) { return $post_id; }
		$subject = isset( $_POST['crc_submit_subject'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['crc_submit_subject'] ) ) : '';
		$size = isset( $_POST['crc_submit_size'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['crc_submit_size'] ) ) : '';
		// Public form, so cap the raw text before parsing it. Row limits below are applied after parsing.
		$materials_text = isset( $_POST['crc_submit_materials'] ) ? substr( (string) wp_unslash( $_POST['crc_submit_materials'] ), 0, 10000 ) : '';
		$steps_text = isset( $_POST['crc_submit_steps'] ) ? substr( (string) wp_unslash( $_POST['crc_submit_steps'] ), 0, 20000 ) : '';
		$materials = array_slice( $this->parse_submission_materials( $materials_text ), 0, 60 );
		$steps = array_slice( $this->parse_submission_steps( $steps_text, $materials ), 0, 100 );
		$meta = new CRC_Meta();
		update_post_meta( $post_id, CRC_Meta::META_SUBJECT, $subject );
		update_post_meta( $post_id, CRC_Meta::META_SIZE, $size );
		update_post_meta( $post_id, CRC_Meta::META_BATCH_SIZE, 1 );
		$craft = CRC_Crafts::normalise_type( isset( $_POST['crc_submit_craft'] ) ? sanitize_key( (string) wp_unslash( $_POST['crc_submit_craft'] ) ) : '' );
		update_post_meta( $post_id, CRC_Meta::META_CRAFT, $craft );
		wp_set_object_terms( $post_id, array( (string) CRC_Crafts::type( $craft )['label'] ), CRC_Taxonomies::TAX_CRAFT, false );
		$safety_notes = isset( $_POST['crc_submit_safety'] ) ? (string) wp_unslash( $_POST['crc_submit_safety'] ) : '';
		if ( '' !== trim( $safety_notes ) ) {
			update_post_meta( $post_id, CRC_Safety::META_SAFETY, CRC_Safety::sanitize( array( 'notes' => $safety_notes ) ) );
		}
		update_post_meta( $post_id, CRC_Meta::META_MATERIALS, $meta->sanitize_repeater_array( $materials, 'material' ) );
		$allowed = array_map( static function( $p ) { return (string) ( $p['id'] ?? '' ); }, $materials );
		update_post_meta( $post_id, CRC_Meta::META_STEPS, $meta->sanitize_repeater_array( $steps, 'step', $allowed ) );
		if ( $limited ) { set_transient( $limit_key, $limit_used + 1, HOUR_IN_SECONDS ); }
		return $post_id;
	}

	/**
	 * The address the rate limit counts against. Defaults to REMOTE_ADDR, which is the only value a
	 * visitor can't fake. Behind a proxy or CDN that's the proxy's address, so everyone shares one
	 * limit; if you trust your proxy's header, return it from this filter.
	 */
	private function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip = (string) apply_filters( 'crc_client_ip', $ip );
		return false !== filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	private function parse_submission_materials( string $text ): array {
		$rows = preg_split( '/\r\n|\r|\n/', trim( $text ) );
		$out = array();
		foreach ( $rows as $line ) {
			$line = trim( (string) $line );
			if ( '' === $line ) { continue; }
			$parts = array_map( 'trim', explode( '|', $line ) );
			// Name | Amount | Unit | Notes. No URLs are accepted from public submissions.
			$out[] = array(
				'id'          => wp_generate_uuid4(),
				'name'        => $parts[0] ?? '',
				'calc_amount' => $parts[1] ?? '',
				'calc_unit'   => $parts[2] ?? 'pcs',
				'notes'       => $parts[3] ?? '',
			);
		}
		return $out;
	}

	private function parse_submission_steps( string $text, array $materials ): array {
		$rows = preg_split( '/\r\n|\r|\n/', trim( $text ) );
		$material_ids = array();
		foreach ( $materials as $material ) {
			if ( ! empty( $material['id'] ) ) { $material_ids[] = (string) $material['id']; }
		}
		$out = array();
		foreach ( $rows as $line ) {
			$line = trim( (string) $line );
			if ( '' === $line ) { continue; }
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			$out[] = array(
				'group' => $parts[0] ?? '',
				'title' => $parts[0] ?? '',
				'body' => $parts[1] ?? $line,
				'materials_used_json' => wp_json_encode( array_slice( $material_ids, 0, min( 2, count( $material_ids ) ) ) ),
			);
		}
		return $out;
	}

	private function fallback_render( \WP_Post $post, string $subject, string $size, array $materials, array $steps, array $schema, bool $print ): string {
		$title = esc_html( get_the_title( $post ) );
		$meta  = esc_html( trim( $subject . ( $subject && $size ? ' | ' : '' ) . $size ) );
		$out  = $print ? '<!doctype html><html><head><meta charset="utf-8"><title>' . $title . '</title></head><body>' : '';
		$out .= '<div class="crc-card crc-card--fallback"><h2>' . $title . '</h2>';
		if ( $meta ) { $out .= '<p>' . $meta . '</p>'; }
		if ( ! empty( $materials ) ) {
			$out .= '<h3>' . esc_html__( 'Materials and equipment', 'craft-recipe-cards' ) . '</h3><ul>';
			foreach ( $materials as $p ) {
				if ( ! is_array( $p ) ) { continue; }
				$label = trim( implode( ' ', array_filter( array( (string) ( $p['brand'] ?? '' ), (string) ( $p['name'] ?? '' ) ) ) ) );
				if ( '' !== $label ) { $out .= '<li>' . esc_html( $label ) . '</li>'; }
			}
			$out .= '</ul>';
		}
		if ( ! empty( $steps ) ) {
			$out .= '<h3>' . esc_html__( 'Steps', 'craft-recipe-cards' ) . '</h3><ol>';
			foreach ( $steps as $s ) {
				if ( ! is_array( $s ) ) { continue; }
				$st = trim( (string) ( $s['title'] ?? '' ) );
				$bd = trim( (string) ( $s['body'] ?? '' ) );
				if ( '' === $st && '' === $bd ) { continue; }
				$out .= '<li><strong>' . esc_html( '' !== $st ? $st : __( 'Step', 'craft-recipe-cards' ) ) . '</strong><br>' . nl2br( esc_html( $bd ) ) . '</li>';
			}
			$out .= '</ol>';
		}
		$out .= '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script></div>';
		$out .= $print ? '</body></html>' : '';
		return $out;
	}
}
