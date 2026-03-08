var _____WB$wombat$assign$function_____=function(name){return (self._wb_wombat && self._wb_wombat.local_init && self._wb_wombat.local_init(name))||self[name];};if(!self.__WB_pmw){self.__WB_pmw=function(obj){this.__WB_source=obj;return this;}}{
let window = _____WB$wombat$assign$function_____("window");
let self = _____WB$wombat$assign$function_____("self");
let document = _____WB$wombat$assign$function_____("document");
let location = _____WB$wombat$assign$function_____("location");
let top = _____WB$wombat$assign$function_____("top");
let parent = _____WB$wombat$assign$function_____("parent");
let frames = _____WB$wombat$assign$function_____("frames");
let opens = _____WB$wombat$assign$function_____("opens");
Drupal.TBMegaMenu = Drupal.TBMegaMenu || {};

(function ($) {
  Drupal.TBMegaMenu.createTouchMenu = function(items) {
    items.children('a, .tb_nolink').each( function() {
      var $item = $(this);
      var tbitem = $(this).parent();

      $item.click( function(event){
        if ($item.hasClass('tb-megamenu-clicked')) {
          var $uri = $item.attr('href');
          if ($uri && $uri !== '#') {
            window.location.href = $uri;
          }
        }
        else {
          event.preventDefault();
          $item.addClass('tb-megamenu-clicked');
          if(!tbitem.hasClass('open')){	
            tbitem.addClass('open');
          }

          // Find any parent siblings that are open and close them.
          tbitem.siblings('.open').find('.tb-megamenu-clicked').removeClass('tb-megamenu-clicked');
          tbitem.siblings('.open').removeClass('open');

          $('body').addClass('tb-megamenu-open');
        }
      });
    });
  }
  
  Drupal.TBMegaMenu.eventStopPropagation = function(event) {
    if (event.stopPropagation) {
      event.stopPropagation();
    }
    else if (window.event) {
      window.event.cancelBubble = true;
    }
  }

  Drupal.behaviors.tbMegaMenuTouchAction = {
    attach: function(context) {
      var isTouch = window.matchMedia('(pointer: coarse)').matches;
      if(isTouch){
        $('html').addClass('touch');
        Drupal.TBMegaMenu.createTouchMenu($('.tb-megamenu ul.nav li.mega').has('.dropdown-menu'));

        // When the user touches anywhere outside of the open menu item, close
        // the open menu item.
        $(document).on('touchstart', function(event) {
          if ($('body').hasClass('tb-megamenu-open') && !$(event.target).closest('.mega.open').length) {
            $('.tb-megamenu ul.nav li.mega a, .tb-megamenu ul.nav li.mega .tb_nolink').removeClass('tb-megamenu-clicked');
            $('.tb-megamenu ul.nav li.mega').removeClass('open');
            $('body').removeClass('tb-megamenu-open');
         }
       });
      }
    }
  }
})(jQuery);

}

/*
     FILE ARCHIVED ON 19:48:17 Jun 04, 2023 AND RETRIEVED FROM THE
     INTERNET ARCHIVE ON 21:56:18 Mar 07, 2026.
     JAVASCRIPT APPENDED BY WAYBACK MACHINE, COPYRIGHT INTERNET ARCHIVE.

     ALL OTHER CONTENT MAY ALSO BE PROTECTED BY COPYRIGHT (17 U.S.C.
     SECTION 108(a)(3)).
*/
/*
playback timings (ms):
  captures_list: 0.573
  exclusion.robots: 0.039
  exclusion.robots.policy: 0.031
  esindex: 0.01
  cdx.remote: 9.2
  LoadShardBlock: 43.946 (3)
  PetaboxLoader3.datanode: 65.057 (5)
  PetaboxLoader3.resolve: 402.379 (2)
  load_resource: 454.067
  loaddict: 17.625
*/