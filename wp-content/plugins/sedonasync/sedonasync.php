<?php
/*/*
Plugin Name: SedonaSync
Plugin URI: http://scriemcodat.ro
description: Auto Sync Stock with SedonaRetail
Sedona Retail Sunc Stoc
Version: 1.2
Author: ScriemCodat.ro
Author URI: http://scriemcodat.ro
License: GPL2
*/


//add_action('admin_menu', 'setup_menu');
//add_action('admin_init', 'register_settings');

function setup_menu(){

    add_submenu_page('edit.php?post_type=product','Sedona Sync','Sedona Sync','manage_woocommerce','sedona-sync','init');
}
global $wpdb;
function init(){

    ob_start(); ?>

    <div class="wrap">



    <?php
    echo ob_get_clean();

        add_action('wp_ajax_myFunction','ajax');
        ob_start(); ?>

        <a href="#" id="syncNomenclator" class="button-primary">Genereaza Facturi</a>
        <p id="updated" class="strong" style="display: none"></p>
        <p id="insered" class="strong" style="display: none"></p>
    </div>
        <script>

            jQuery('#syncNomenclator').click(function() {

                jQuery('#updated').css('display','none');

                // This does the ajax request
                jQuery.ajax({
                    url: "<?php echo plugins_url( 'admin-ajax.php', __FILE__ ); ?>", // or example_ajax_obj.ajaxurl if using on frontend
                    dataType: 'json',
                    method : 'post',

                    success:function(data) {
                        // This outputs the result of the ajax request
                        //console.log(data)

                        /*if (!data.success){
                            alert('Datele de conectare nu sunt corecste!')
                            return;
                        }*/
                        jQuery('#updated').text(data.data.message).css('display','block');
                    },

                });


            });
        </script>


        <div class="clearfix"></div>
        <br>



        <?php


}