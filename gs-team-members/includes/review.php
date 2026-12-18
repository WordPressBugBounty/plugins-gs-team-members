<?php
namespace GSTEAM;

/**
 * Protect direct access
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Asks for a WordPress.org review without getting in the way:
 * - a small card, only after a shortcode has just been saved, at most once a month
 *   and three times in all;
 * - a rating line in the admin footer of the GS Team screens.
 * "Leave a Review" and "Already Did" end both for good, for every user on the site.
 */
class Review {

    const WAIT       = 14 * DAY_IN_SECONDS;
    const SNOOZE     = 30 * DAY_IN_SECONDS;
    const MAX_ASKS   = 3;
    const MENU       = 'edit.php?post_type=gs_team';
    const NONCE      = 'gs_team_review_prompt';
    const REVIEW_URL = 'https://wordpress.org/support/plugin/gs-team-members/reviews/#new-post';

    public function __construct() {
        add_action( 'admin_init', [ $this, 'start_timer' ] );
        add_action( 'admin_footer', [ $this, 'render_card' ] );
        add_filter( 'admin_footer_text', [ $this, 'footer_text' ], 99 );
        add_action( 'wp_ajax_gs_team_review_prompt', [ $this, 'save_answer' ] );
    }

    public function start_timer() {
        if ( ! get_option( 'gsteam_active_time' ) ) add_option( 'gsteam_active_time', time() );
    }

    private function can_ask() {

        global $parent_file;

        return $parent_file === self::MENU
            && current_user_can( 'manage_options' )
            && ! get_option( 'gsteam_review_dismiss' );
    }

    private function card_is_due() {

        $now   = time();
        $asked = (array) get_option( 'gsteam_review_asked', [] );

        if ( $now - (int) get_option( 'gsteam_active_time', $now ) < self::WAIT ) return false;

        if ( (int) ( $asked['times'] ?? 0 ) >= self::MAX_ASKS ) return false;

        return $now - (int) ( $asked['last'] ?? 0 ) >= self::SNOOZE;
    }

    public function footer_text( $text ) {

        if ( ! $this->can_ask() ) return $text;

        return sprintf(
            /* translators: 1: plugin name, 2: link with five stars */
            esc_html__( 'Enjoying %1$s? Please rate it %2$s on WordPress.org.', 'gsteam' ),
            '<strong>GS Team Members</strong>',
            sprintf(
                '<a href="%s" target="_blank" rel="noopener noreferrer" aria-label="%s" style="text-decoration:none;color:#5e6be5;">&#9733;&#9733;&#9733;&#9733;&#9733;</a>',
                esc_url( self::REVIEW_URL ),
                esc_attr__( 'Leave a review on WordPress.org', 'gsteam' )
            )
        );
    }

    /**
     * Printed hidden on the Team Shortcode page. The script shows it after a successful save.
     */
    public function render_card() {

        if ( ( $_GET['page'] ?? '' ) !== 'gs-team-shortcode' || ! $this->can_ask() || ! $this->card_is_due() ) return;

        ?>
        <div class="gs-team-review" role="region" aria-label="<?php esc_attr_e( 'Leave a review', 'gsteam' ); ?>" hidden>
            <button type="button" class="gs-team-review__close" data-review-answer="later" aria-label="<?php esc_attr_e( 'Close', 'gsteam' ); ?>">&times;</button>
            <strong><?php esc_html_e( 'Your team is ready!', 'gsteam' ); ?></strong>
            <p><?php esc_html_e( 'If GS Team Members helped, a quick rating on WordPress.org helps other people find it.', 'gsteam' ); ?></p>
            <div class="gs-team-review__actions">
                <a class="gs-team-review__button gs-team-review__button--primary" href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener noreferrer" data-review-answer="done"><?php esc_html_e( 'Leave a Review', 'gsteam' ); ?></a>
                <button type="button" class="gs-team-review__button" data-review-answer="done"><?php esc_html_e( 'Already Did', 'gsteam' ); ?></button>
            </div>
        </div>

        <style>
            .gs-team-review { position: fixed; right: 24px; bottom: 24px; z-index: 9990; box-sizing: border-box; width: 340px; max-width: calc(100vw - 48px); padding: 18px 20px; background: #fff; border: 1px solid #d9dcf8; border-radius: 12px; box-shadow: 0 12px 32px rgba(30, 34, 90, .16); font-size: 13px; line-height: 1.5; animation: gs-team-review-in .25s ease; }
            .gs-team-review[hidden] { display: none; }
            .gs-team-review strong { display: block; padding-right: 24px; font-size: 15px; }
            .gs-team-review p { margin: 4px 0 14px; font-size: 13px; color: #50575e; }
            .gs-team-review__actions { display: flex; flex-wrap: wrap; gap: 8px; }
            .gs-team-review__button { display: inline-flex; align-items: center; min-height: 36px; padding: 0 16px; color: #50575e; background: #f6f7f7; border: 1px solid #e5e5e5; border-radius: 9px; font-size: 13px; font-weight: 600; line-height: 1; text-decoration: none; cursor: pointer; }
            .gs-team-review__button:hover { color: #5e6be5; background: #f1f2fd; border-color: #d9dcf8; }
            .gs-team-review__button--primary { color: #fff; background: #5e6be5; border-color: #5e6be5; }
            .gs-team-review__button--primary:hover, .gs-team-review__button--primary:focus { color: #fff; background: #4b57d1; border-color: #4b57d1; }
            .gs-team-review__close { position: absolute; top: 8px; right: 10px; width: 28px; height: 28px; padding: 0; color: #787c82; background: none; border: 0; border-radius: 6px; font-size: 20px; line-height: 1; cursor: pointer; }
            .gs-team-review__close:hover { color: #5e6be5; }
            .gs-team-review__button:focus-visible, .gs-team-review__close:focus-visible { outline: 2px solid #5e6be5; outline-offset: 2px; }
            @keyframes gs-team-review-in { from { opacity: 0; transform: translateY(12px); } }
            @media (prefers-reduced-motion: reduce) { .gs-team-review { animation: none; } }
        </style>

        <script>
            jQuery( function( $ ) {

                var $card = $( '.gs-team-review' );
                var shown = false;

                function answer( value ) {
                    fetch( <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, {
                        method: 'POST',
                        credentials: 'same-origin',
                        keepalive: true,
                        body: new URLSearchParams( {
                            action: 'gs_team_review_prompt',
                            answer: value,
                            _ajax_nonce: <?php echo wp_json_encode( wp_create_nonce( self::NONCE ) ); ?>
                        } )
                    } );
                }

                $( document ).on( 'ajaxSuccess', function( event, xhr, options, response ) {

                    if ( shown || ! response || ! response.success ) return;
                    if ( ! /(^|&)action=gsteam_(create|update)_shortcode(&|$)/.test( String( options.data || '' ) ) ) return;

                    shown = true;

                    setTimeout( function() {
                        $card.removeAttr( 'hidden' );
                        answer( 'shown' );
                    }, 6000 );
                } );

                $card.on( 'click', '[data-review-answer]', function() {
                    if ( $( this ).data( 'review-answer' ) === 'done' ) answer( 'done' );
                    $card.remove();
                } );
            } );
        </script>
        <?php
    }

    public function save_answer() {

        check_ajax_referer( self::NONCE );

        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( null, 403 );

        if ( ( $_POST['answer'] ?? '' ) === 'done' ) {
            update_option( 'gsteam_review_dismiss', 1 );
        } else {
            $asked = (array) get_option( 'gsteam_review_asked', [] );
            update_option( 'gsteam_review_asked', [ 'times' => (int) ( $asked['times'] ?? 0 ) + 1, 'last' => time() ], false );
        }

        wp_send_json_success();
    }

}
