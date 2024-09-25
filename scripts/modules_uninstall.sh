# Module List
#blazy, blazy_ui, content_type_clone, views_year_filter, filefield_paths, inline_entity_form
#file - moved to core

# disabled - menu_breadcrumb, slick, slick_ui,slick_views, anchor_link,backup_migrate, blazy, blazy_ui, entity_browser_example,lb_anchor_nav, libraries, menu_breadcrumb,slick,slick_ui,slick_views
#
drush pmu anchor_link, backup_migrate,better_exposed_filters,blazy,blazy_ui #sucess
drush pmu ckeditor_accordion,content_type_clone,crop,devel,easy_breadcrumb #
drush pmu entity_browser,entity_browser_example,entity_browser_entity_form,entity_browser_enhanced,fakeobjects #success
drush pmu field_tools,file_delete,filefield_paths,focal_point,image_slider
drush pmu inline_entity_form,jquery_ui,jquery_ui_button,jquery_ui_checkboxradio,jquery_ui_controlgroup #success
drush pmu jquery_ui_datepicker,jquery_ui_dialog,jquery_ui_draggable,jquery_ui_resizable,jquery_ui_slider
drush pmu jquery_ui_touch_punch,layout_custom_section_classes,lb_anchor_nav,libraries,media_duplicates #sucess
drush pmu menu_breadcrumb,migrate_source_csv,migrate_tools,path_redirect_import,pathauto #success
drush pmu redirect,serial,migrate_tools,social_media,table_of_contents
drush pmu token,twig_tweak,views_year_filter #sucess

#cannoty remove modules
#bacause they have content
  #crop, image_slider, redirect, serial
#In PmCommands.php line 214:
#
#  redirect: There is content for the entity type: Redirect. <a href="/admin/modules/uninstall/entity/redirect">Remove redirect entities</a>./nserial: The <em class="placeholder">Serial</em> field type is used in the follow
#  ing field: node.field_id

#devel_generate, devel

