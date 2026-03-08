var _____WB$wombat$assign$function_____=function(name){return (self._wb_wombat && self._wb_wombat.local_init && self._wb_wombat.local_init(name))||self[name];};if(!self.__WB_pmw){self.__WB_pmw=function(obj){this.__WB_source=obj;return this;}}{
let window = _____WB$wombat$assign$function_____("window");
let self = _____WB$wombat$assign$function_____("self");
let document = _____WB$wombat$assign$function_____("document");
let location = _____WB$wombat$assign$function_____("location");
let top = _____WB$wombat$assign$function_____("top");
let parent = _____WB$wombat$assign$function_____("parent");
let frames = _____WB$wombat$assign$function_____("frames");
let opens = _____WB$wombat$assign$function_____("opens");
/* Source and licensing information for the line(s) below can be found at https://calafco.org/sites/all/modules/tb_megamenu/js/tb-megamenu-frontend.js. */

Drupal.TBMegaMenu=Drupal.TBMegaMenu||{};(function($){Drupal.TBMegaMenu.oldWindowWidth=0;Drupal.TBMegaMenu.displayedMenuMobile=false;Drupal.TBMegaMenu.supportedScreens=[980];Drupal.TBMegaMenu.menuResponsive=function(){var windowWidth=window.innerWidth?window.innerWidth:$(window).width();var navCollapse=$('.tb-megamenu').children('.nav-collapse');if(windowWidth<Drupal.TBMegaMenu.supportedScreens[0]){navCollapse.addClass('collapse');if(Drupal.TBMegaMenu.displayedMenuMobile){navCollapse.css({height:'auto',overflow:'visible'});}else{navCollapse.css({height:0,overflow:'hidden'});}}else{navCollapse.removeClass('collapse');if(navCollapse.height()<=0){navCollapse.css({height:'auto',overflow:'visible'});}}};Drupal.behaviors.tbMegaMenuAction={attach:function(context){$('.tb-megamenu-button',context).once('menuIstance',function(){var This=this;$(This).click(function(){if(parseInt($(this).parent().children('.nav-collapse').height())){$(this).parent().children('.nav-collapse').css({height:0,overflow:'hidden'});Drupal.TBMegaMenu.displayedMenuMobile=false;}
else{$(this).parent().children('.nav-collapse').css({height:'auto',overflow:'visible'});Drupal.TBMegaMenu.displayedMenuMobile=true;}});});var isTouch='ontouchstart'in window&&!(/hp-tablet/gi).test(navigator.appVersion);if(!isTouch){$(document).ready(function($){var mm_duration=0;$('.tb-megamenu').each(function(){if($(this).data('duration')){mm_duration=$(this).data('duration');}});var mm_timeout=mm_duration?100+mm_duration:500;$('.nav > li, li.mega').hover(function(event){var $this=$(this);if($this.hasClass('mega')){$this.addClass('animating');clearTimeout($this.data('animatingTimeout'));$this.data('animatingTimeout',setTimeout(function(){$this.removeClass('animating')},mm_timeout));clearTimeout($this.data('hoverTimeout'));$this.data('hoverTimeout',setTimeout(function(){$this.addClass('open')},100));}else{clearTimeout($this.data('hoverTimeout'));$this.data('hoverTimeout',setTimeout(function(){$this.addClass('open')},100));}},function(event){var $this=$(this);if($this.hasClass('mega')){$this.addClass('animating');clearTimeout($this.data('animatingTimeout'));$this.data('animatingTimeout',setTimeout(function(){$this.removeClass('animating')},mm_timeout));clearTimeout($this.data('hoverTimeout'));$this.data('hoverTimeout',setTimeout(function(){$this.removeClass('open')},100));}else{clearTimeout($this.data('hoverTimeout'));$this.data('hoverTimeout',setTimeout(function(){$this.removeClass('open')},100));}});});}
$(window).resize(function(){var windowWidth=window.innerWidth?window.innerWidth:$(window).width();if(windowWidth!=Drupal.TBMegaMenu.oldWindowWidth){Drupal.TBMegaMenu.oldWindowWidth=windowWidth;Drupal.TBMegaMenu.menuResponsive();}});},}})(jQuery);;;
/* Source and licensing information for the above line(s) can be found at https://calafco.org/sites/all/modules/tb_megamenu/js/tb-megamenu-frontend.js. */
;/*})'"*/
/* Source and licensing information for the line(s) below can be found at https://calafco.org/sites/all/modules/tb_megamenu/js/tb-megamenu-touch.js. */

Drupal.TBMegaMenu=Drupal.TBMegaMenu||{};(function($){Drupal.TBMegaMenu.createTouchMenu=function(items){items.children('a').each(function(){var $item=$(this);var tbitem=$(this).parent();$item.click(function(event){if($item.hasClass('tb-megamenu-clicked')){var $uri=$item.attr('href');window.location.href=$uri;}
else{event.preventDefault();$item.addClass('tb-megamenu-clicked');if(!tbitem.hasClass('open')){tbitem.addClass('open');}}}).closest('li').mouseleave(function(){$item.removeClass('tb-megamenu-clicked');tbitem.removeClass('open');});});}
Drupal.TBMegaMenu.eventStopPropagation=function(event){if(event.stopPropagation){event.stopPropagation();}
else if(window.event){window.event.cancelBubble=true;}}
Drupal.behaviors.tbMegaMenuTouchAction={attach:function(context){var isTouch='ontouchstart'in window&&!(/hp-tablet/gi).test(navigator.appVersion);if(isTouch){$('html').addClass('touch');Drupal.TBMegaMenu.createTouchMenu($('.tb-megamenu ul.nav li.mega').has('.dropdown-menu'));}}}})(jQuery);;;
/* Source and licensing information for the above line(s) can be found at https://calafco.org/sites/all/modules/tb_megamenu/js/tb-megamenu-touch.js. */
;/*})'"*/

}

/*
     FILE ARCHIVED ON 19:49:48 Jan 01, 2020 AND RETRIEVED FROM THE
     INTERNET ARCHIVE ON 23:27:22 Mar 07, 2026.
     JAVASCRIPT APPENDED BY WAYBACK MACHINE, COPYRIGHT INTERNET ARCHIVE.

     ALL OTHER CONTENT MAY ALSO BE PROTECTED BY COPYRIGHT (17 U.S.C.
     SECTION 108(a)(3)).
*/
/*
playback timings (ms):
  captures_list: 0.805
  exclusion.robots: 0.116
  exclusion.robots.policy: 0.102
  esindex: 0.013
  cdx.remote: 9.012
  LoadShardBlock: 142.615 (3)
  PetaboxLoader3.datanode: 142.882 (5)
  PetaboxLoader3.resolve: 1187.85 (4)
  load_resource: 1271.307 (2)
*/