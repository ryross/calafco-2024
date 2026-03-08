var _____WB$wombat$assign$function_____=function(name){return (self._wb_wombat && self._wb_wombat.local_init && self._wb_wombat.local_init(name))||self[name];};if(!self.__WB_pmw){self.__WB_pmw=function(obj){this.__WB_source=obj;return this;}}{
let window = _____WB$wombat$assign$function_____("window");
let self = _____WB$wombat$assign$function_____("self");
let document = _____WB$wombat$assign$function_____("document");
let location = _____WB$wombat$assign$function_____("location");
let top = _____WB$wombat$assign$function_____("top");
let parent = _____WB$wombat$assign$function_____("parent");
let frames = _____WB$wombat$assign$function_____("frames");
let opens = _____WB$wombat$assign$function_____("opens");
/**
 * Workaround for deprecated $.browser which was removed in jQuery 1.9
 * @see https://api.jquery.com/jquery.browser/
 */
(function ($) {
  if ($.browser===undefined) {
    $.browser={};
    $.browser.msie=false;
    $.browser.version=0;
    if (navigator.userAgent.match(/MSIE ([0-9]+)\./)) {
      $.browser.msie=true;
      $.browser.version=RegExp.$1;
    }
  }
})(jQuery);

}

/*
     FILE ARCHIVED ON 19:46:57 Jun 04, 2023 AND RETRIEVED FROM THE
     INTERNET ARCHIVE ON 21:56:05 Mar 07, 2026.
     JAVASCRIPT APPENDED BY WAYBACK MACHINE, COPYRIGHT INTERNET ARCHIVE.

     ALL OTHER CONTENT MAY ALSO BE PROTECTED BY COPYRIGHT (17 U.S.C.
     SECTION 108(a)(3)).
*/
/*
playback timings (ms):
  captures_list: 0.571
  exclusion.robots: 0.038
  exclusion.robots.policy: 0.03
  esindex: 0.008
  cdx.remote: 24.134
  LoadShardBlock: 197.076 (3)
  PetaboxLoader3.datanode: 209.549 (5)
  PetaboxLoader3.resolve: 134.061 (2)
  load_resource: 160.249
  loaddict: 48.222
*/