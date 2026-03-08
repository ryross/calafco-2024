var _____WB$wombat$assign$function_____=function(name){return (self._wb_wombat && self._wb_wombat.local_init && self._wb_wombat.local_init(name))||self[name];};if(!self.__WB_pmw){self.__WB_pmw=function(obj){this.__WB_source=obj;return this;}}{
let window = _____WB$wombat$assign$function_____("window");
let self = _____WB$wombat$assign$function_____("self");
let document = _____WB$wombat$assign$function_____("document");
let location = _____WB$wombat$assign$function_____("location");
let top = _____WB$wombat$assign$function_____("top");
let parent = _____WB$wombat$assign$function_____("parent");
let frames = _____WB$wombat$assign$function_____("frames");
let opens = _____WB$wombat$assign$function_____("opens");
/* Source and licensing information for the line(s) below can be found at https://calafco.org/sites/all/themes/bootstrap/js/bootstrap.js. */

var Drupal=Drupal||{};(function($,Drupal){"use strict";var $document=$(document);Drupal.behaviors.bootstrap={attach:function(context){$(context).find('.tabbable').once('bootstrap-tabs',function(){var $wrapper=$(this);var $tabs=$wrapper.find('.nav-tabs');var $content=$wrapper.find('.tab-content');var borderRadius=parseInt($content.css('borderBottomRightRadius'),10);var bootstrapTabResize=function(){if($wrapper.hasClass('tabs-left')||$wrapper.hasClass('tabs-right')){$content.css('min-height',$tabs.outerHeight());}};bootstrapTabResize();if($wrapper.hasClass('tabs-left')||$wrapper.hasClass('tabs-right')){$tabs.on('shown.bs.tab','a[data-toggle="tab"]',function(e){bootstrapTabResize();if($wrapper.hasClass('tabs-left')){if($(e.target).parent().is(':first-child')){$content.css('borderTopLeftRadius','0');}
else{$content.css('borderTopLeftRadius',borderRadius+'px');}}
else{if($(e.target).parent().is(':first-child')){$content.css('borderTopRightRadius','0');}
else{$content.css('borderTopRightRadius',borderRadius+'px');}}});}});}};Drupal.behaviors.bootstrapFormHasError={attach:function(context,settings){if(settings.bootstrap&&settings.bootstrap.formHasError){var $context=$(context);$context.find('.form-item.has-error:not(.form-type-password.has-feedback)').once('error',function(){var $formItem=$(this);var $input=$formItem.find(':input');$input.on('keyup focus blur',function(){var value=$input.val()||false;$formItem[value?'removeClass':'addClass']('has-error');$input[value?'removeClass':'addClass']('error');});});}}};Drupal.behaviors.bootstrapPopovers={attach:function(context,settings){if(!settings.bootstrap||!settings.bootstrap.popoverEnabled||!$.fn.popover){return;}
if(settings.bootstrap.popoverOptions.triggerAutoclose){var $currentPopover=null;$document.on('show.bs.popover','[data-toggle=popover]',function(){var $trigger=$(this);var popover=$trigger.data('bs.popover');if(popover.options.originalTrigger==='click'){if($currentPopover&&!$currentPopover.is($trigger)){$currentPopover.popover('hide');}
$currentPopover=$trigger;}}).on('click',function(e){var $target=$(e.target);var popover=$target.is('[data-toggle=popover]')&&$target.data('bs.popover');if($currentPopover&&!$target.is('[data-toggle=popover]')&&!$target.closest('.popover.in')[0]){$currentPopover.popover('hide');$currentPopover=null;}});}
var elements=$(context).find('[data-toggle=popover]').toArray();for(var i=0;i<elements.length;i++){var $element=$(elements[i]);var options=$.extend({},$.fn.popover.Constructor.DEFAULTS,settings.bootstrap.popoverOptions,$element.data());options.originalTrigger=options.trigger;if(options.trigger==='click'){options.trigger='manual';}
var target=options.target||$element.is('a[href^="#"]')&&$element.attr('href');var $target=$document.find(target).clone();if(!options.content&&$target[0]){$target.removeClass('element-invisible hidden').removeAttr('aria-hidden');options.content=$target.wrap('<div/>').parent()[options.html?'html':'text']()||'';}
$element.popover(options);if(options.originalTrigger==='click'){$element.off('click.drupal.bootstrap.popover').on('click.drupal.bootstrap.popover',function(e){$(this).popover('toggle');e.preventDefault();e.stopPropagation();});}}},detach:function(context,settings){if(!settings.bootstrap||!settings.bootstrap.popoverEnabled||!$.fn.popover){return;}
$(context).find('[data-toggle="popover"]').off('click.drupal.bootstrap.popover').popover('destroy');}};Drupal.behaviors.bootstrapTooltips={attach:function(context,settings){if(settings.bootstrap&&settings.bootstrap.tooltipEnabled){var elements=$(context).find('[data-toggle="tooltip"]').toArray();for(var i=0;i<elements.length;i++){var $element=$(elements[i]);var options=$.extend({},settings.bootstrap.tooltipOptions,$element.data());$element.tooltip(options);}}}};var $scrollableElement=$();Drupal.behaviors.bootstrapAnchors={attach:function(context,settings){var i,elements=['html','body'];if(!$scrollableElement.length){for(i=0;i<elements.length;i++){var $element=$(elements[i]);if($element.scrollTop()>0){$scrollableElement=$element;break;}
else{$element.scrollTop(1);if($element.scrollTop()>0){$element.scrollTop(0);$scrollableElement=$element;break;}}}}
if(!settings.bootstrap||settings.bootstrap.anchorsFix!=='1'){return;}
var anchors=$(context).find('a').toArray();for(i=0;i<anchors.length;i++){if(!anchors[i].scrollTo){this.bootstrapAnchor(anchors[i]);}}
$scrollableElement.once('bootstrap-anchors',function(){$scrollableElement.on('click.bootstrap-anchors','a[href*="#"]:not([data-toggle],[data-target],[data-slide])',function(e){if(this.scrollTo){this.scrollTo(e);}});});},bootstrapAnchor:function(element){element.validAnchor=element.nodeName==='A'&&(location.hostname===element.hostname||!element.hostname)&&(element.hash.replace(/#/,'').length>0);element.scrollTo=function(event){var attr='id';var $target=$(element.hash);if(!$target.length){attr='name';$target=$('[name="'+element.hash.replace('#','')+'"]');}
if(!this.validAnchor&&!$target.length){return;}
var offset=$target.offset().top-parseInt($scrollableElement.css('paddingTop'),10)-parseInt($scrollableElement.css('marginTop'),10);if(offset>0){if(event){event.preventDefault();}
var $fakeAnchor=$('<div/>').addClass('element-invisible').attr(attr,$target.attr(attr)).css({position:'absolute',top:offset+'px',zIndex:-1000}).appendTo($scrollableElement);$target.removeAttr(attr);var complete=function(){location.hash=element.hash;$fakeAnchor.remove();$target.attr(attr,element.hash.replace('#',''));};if(Drupal.settings.bootstrap.anchorsSmoothScrolling){$scrollableElement.animate({scrollTop:offset,avoidTransforms:true},400,complete);}
else{$scrollableElement.scrollTop(offset);complete();}}};}};Drupal.theme.tableDragChangedMarker=function(){return'<span class="tabledrag-changed glyphicon glyphicon-warning-sign text-warning"></span>';};Drupal.theme.tableDragChangedWarning=function(){return'<div class="tabledrag-changed-warning alert alert-warning messages warning">'+Drupal.theme('tableDragChangedMarker')+' '+Drupal.t('Changes made in this table will not be saved until the form is submitted.')+'</div>';};})(jQuery,Drupal);;
/* Source and licensing information for the above line(s) can be found at https://calafco.org/sites/all/themes/bootstrap/js/bootstrap.js. */
;/*})'"*/

}

/*
     FILE ARCHIVED ON 00:58:55 Apr 18, 2022 AND RETRIEVED FROM THE
     INTERNET ARCHIVE ON 23:27:38 Mar 07, 2026.
     JAVASCRIPT APPENDED BY WAYBACK MACHINE, COPYRIGHT INTERNET ARCHIVE.

     ALL OTHER CONTENT MAY ALSO BE PROTECTED BY COPYRIGHT (17 U.S.C.
     SECTION 108(a)(3)).
*/
/*
playback timings (ms):
  captures_list: 0.901
  exclusion.robots: 0.107
  exclusion.robots.policy: 0.093
  esindex: 0.016
  cdx.remote: 8.435
  LoadShardBlock: 382.274 (3)
  PetaboxLoader3.datanode: 135.624 (6)
  PetaboxLoader3.resolve: 413.024 (3)
  load_resource: 208.334 (2)
  loaddict: 30.9
*/