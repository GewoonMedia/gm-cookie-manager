(function(w){
  "use strict";

  // bootstrap vanuit PHP
  var BOOT = w.GMCM_BOOTSTRAP || {};
  var GTM_ID = BOOT.gtm_id || null;
  var options = {
    title: BOOT.title || "Welkom op de website",
    visibility: BOOT.visibility || "once",
    links: BOOT.links || {privacy:"/privacy-beleid/", cookies:"/privacy/cookies"},
    styling: BOOT.styling || {}
  };

  // Local helpers
  function deepMerge(t, s){ for (var k in s){ if(s[k] && typeof s[k]==='object' && !Array.isArray(s[k])){ t[k]=deepMerge(t[k]||{}, s[k]); } else { t[k]=s[k]; } } return t; }
  function cssVar(name, val){ return val? ("--"+name+": "+val+";\n") : ""; }

  // Consent storage
  var consentKey = 'cookieConsent';
  function getConsent(){ try{ return JSON.parse(localStorage.getItem(consentKey))||{}; }catch(e){ return {}; } }
  function setConsent(c){ localStorage.setItem(consentKey, JSON.stringify(c)); }

  // Ensure dataLayer/gtag present
  w.dataLayer = w.dataLayer || [];
  function gtag(){ w.dataLayer.push(arguments); }

  // Inject CSS (from plugin or external already enqueued)
  (function injectVars(){
    var s = options.styling || {};
    var css = ":root{\n"+
      cssVar('borderRadius', (s.borderRadius? (String(s.borderRadius).endsWith('px')?s.borderRadius:(s.borderRadius+"px")) : ''))+
      cssVar('backgroundColor', s.backgroundColor)+
      cssVar('colorPrimary', s.colorPrimary)+
      cssVar('colorSecundary', s.colorSecundary)+
      cssVar('titleFontFamily', s.title && s.title.fontFamily)+
      cssVar('titleFontSize', s.title && s.title.fontSize)+
      cssVar('titleLineHeight', s.title && s.title.lineHeight)+
      cssVar('titleColor', s.title && s.title.color)+
      cssVar('textFontFamily', s.text && s.text.fontFamily)+
      cssVar('textFontSize', s.text && s.text.fontSize)+
      cssVar('textLineHeight', s.text && s.text.lineHeight)+
      cssVar('buttonFontFamily', s.buttons && s.buttons.fontFamily)+
      cssVar('buttonBorderRadius', s.buttons && s.buttons.borderRadius? (String(s.buttons.borderRadius).endsWith('px')?s.buttons.borderRadius:(s.buttons.borderRadius+"px")) : '')+
      cssVar('buttonPrimaryFontsize', s.buttons && s.buttons.primary && s.buttons.primary.fontSize)+
      cssVar('buttonPrimaryBorderradius', s.buttons && s.buttons.primary && s.buttons.primary.borderRadius)+
      cssVar('buttonPrimaryColor', s.buttons && s.buttons.primary && s.buttons.primary.color)+
      cssVar('buttonPrimaryBackgroundcolor', s.buttons && s.buttons.primary && s.buttons.primary.backgroundColor)+
      cssVar('buttonPrimaryColorHover', s.buttons && s.buttons.primary && s.buttons.primary.colorHover)+
      cssVar('buttonPrimaryBackgroundcolorHover', s.buttons && s.buttons.primary && s.buttons.primary.backgroundColorHover)+
      cssVar('buttonSecundaryFontsize', s.buttons && s.buttons.secundary && s.buttons.secundary.fontSize)+
      cssVar('buttonSecundaryLineHeight', s.buttons && s.buttons.secundary && s.buttons.secundary.lineHeight)+
      cssVar('buttonSecundaryBorderradius', s.buttons && s.buttons.secundary && s.buttons.secundary.borderRadius)+
      cssVar('buttonSecundaryColor', s.buttons && s.buttons.secundary && s.buttons.secundary.color)+
      cssVar('buttonSecundaryBackgroundcolor', s.buttons && s.buttons.secundary && s.buttons.secundary.backgroundColor)+
      cssVar('buttonSecundaryColorHover', s.buttons && s.buttons.secundary && s.buttons.secundary.colorHover)+
      cssVar('buttonSecundaryBackgroundcolorHover', s.buttons && s.buttons.secundary && s.buttons.secundary.backgroundColorHover)+
      cssVar('colorPrimaryHover', s.buttons && s.buttons.primary && s.buttons.primary.colorHover ? s.buttons.primary.colorHover : s.colorPrimary ? s.colorPrimary : '') +
      cssVar('textColor', s.text && s.text.color)+
      "}\n";
    var el = document.createElement('style'); el.type='text/css'; el.appendChild(document.createTextNode(css)); document.head.appendChild(el);
  })();

  function bannerHtml(){
    return '\n<div id="gm-cookies" class="gm-cookies">\n' +
      '  <div class="gm-cookies__main gm-cookies__main--all">\n' +
      '    <span class="gm-cookies__title">'+ (options.title||'Cookies') +'</span>\n' +
      '    <div class="gm-cookies__content">\n' +
      '      <p>Wij maken gebruik van cookies om de website optimaal te laten werken.<br />Lees meer over <a href="'+(options.links.cookies||'/cookies')+'">cookies</a> en <a href="'+(options.links.privacy||'/privacy-beleid')+'">privacybeleid</a>.</p>\n' +
      '    </div>\n' +
      '    <div class="gm-cookies__actions">\n' +
      '      <button id="gm-accept-all" class="gm-cookies__button gm-cookies__button--primary"><span>Akkoord</span></button>\n' +
      '      <button id="gm-decline-all" class="gm-cookies__button gm-cookies__button--secundary"><span>Weiger</span></button>\n' +
      '      <button id="gm-open-self" class="gm-cookies__button gm-cookies__button--link"><span>Zelf instellen</span></button>\n' +
      '    </div>\n' +
      '  </div>\n' +
      '  <div class="gm-cookies__main gm-cookies__main--self">\n' +
      '    <span class="gm-cookies__title">'+ (options.title||'Cookies') +'</span>\n' +
      '    <div class="gm-cookies__content gm-cookies__content--checklist">\n' +
      '      <div class="gm-cookies__content--checklist--item">\n' +
      '        <div class="gm-cookies__content--checklist--item--input"><input type="checkbox" id="gm-essential" checked disabled></div>\n' +
      '        <label for="gm-essential" class="gm-cookies__content--checklist--item--label"><strong>Noodzakelijk</strong><p>Altijd aan voor basisfunctionaliteit.</p></label>\n' +
      '      </div>\n' +
      '      <div class="gm-cookies__content--checklist--item">\n' +
      '        <div class="gm-cookies__content--checklist--item--input"><input type="checkbox" id="gm-preferences" checked></div>\n' +
      '        <label for="gm-preferences" class="gm-cookies__content--checklist--item--label"><strong>Voorkeuren</strong><p>Bijv. formulierfunctionaliteit.</p></label>\n' +
      '      </div>\n' +
      '      <div class="gm-cookies__content--checklist--item">\n' +
      '        <div class="gm-cookies__content--checklist--item--input"><input type="checkbox" id="gm-statistics" checked></div>\n' +
      '        <label for="gm-statistics" class="gm-cookies__content--checklist--item--label"><strong>Statistieken</strong><p>Inzicht in gebruik en verbetering.</p></label>\n' +
      '      </div>\n' +
      '      <div class="gm-cookies__content--checklist--item">\n' +
      '        <div class="gm-cookies__content--checklist--item--input"><input type="checkbox" id="gm-marketing" checked></div>\n' +
      '        <label for="gm-marketing" class="gm-cookies__content--checklist--item--label"><strong>Marketing</strong><p>Campagnemeting, geen persoonsgegevens gedeeld.</p></label>\n' +
      '      </div>\n' +
      '    </div>\n' +
      '    <div class="gm-cookies__actions">\n' +
      '      <button id="gm-accept-selected" class="gm-cookies__button gm-cookies__button--primary"><span>Accepteren</span></button>\n' +
      '      <button id="gm-decline-self" class="gm-cookies__button gm-cookies__button--primary"><span>Voorkeuren opslaan</span></button>\n' +
      // '      <button id="gm-later" class="gm-cookies__button gm-cookies__button--secundary"><span>Later</span></button>\n' +
      '    </div>\n' +
      '  </div>\n' +
      '</div>';
  }

  var bannerVisible = false;
  // kleine helper: event binding die niks doet als element niet bestaat
  function on(root, selectorOrId, type, handler){
    var el = (selectorOrId[0]==='#' || selectorOrId.indexOf('#')===0)
      ? (root.querySelector(selectorOrId) || document.querySelector(selectorOrId))
      : (root.querySelector(selectorOrId));
    if(!el) return; el.addEventListener(type, handler, {passive:false});
  }
  function showBanner(){
    if (bannerVisible) return;
    // check of hij al bestaat (andere plugin of dubbel init)
    var existing = document.getElementById('gm-cookies');
    if (existing) { bannerVisible = true; attachHandlers(existing); return; }

    // inject markup
    var wrap = document.createElement('div');
    wrap.innerHTML = bannerHtml();
    var node = wrap.firstElementChild; // veiliger dan firstChild (skip tekstnodes)
    if(!node){ return; }
    document.body.appendChild(node);
    bannerVisible = true;
    attachHandlers(node);
  }
  function attachHandlers(root){
    // hoofdknoppen
    on(root, '#gm-decline-all', 'click', function(){
      var c={essential:false,preferences:false,statistics:false,marketing:false}; setConsent(c); consentUpdate(c); removeBanner();
    });
    on(root, '#gm-open-self', 'click', function(){ var r=document.getElementById('gm-cookies'); if(r){ r.classList.toggle('gm-cookies--self'); } });
    on(root, '#gm-accept-all', 'click', function(){
      var c={essential:true,preferences:true,statistics:true,marketing:true}; setConsent(c); consentUpdate(c); removeBanner();
    });
    // self-mode knoppen
    on(root, '#gm-accept-selected', 'click', function(){
      var pref=(document.getElementById('gm-preferences')||{checked:false}).checked;
      var stat=(document.getElementById('gm-statistics')||{checked:false}).checked;
      var mark=(document.getElementById('gm-marketing')||{checked:false}).checked;
      var c={ essential:true, preferences:pref, statistics:stat, marketing:mark };
      setConsent(c); consentUpdate(c); removeBanner();
    });
    on(root, '#gm-decline-self', 'click', function(){
      var c={essential:false,preferences:false,statistics:false,marketing:false}; setConsent(c); consentUpdate(c); removeBanner();
    });
    on(root, '#gm-later', 'click', function(){ removeBanner(); });
  }
  function el(id){ return document.getElementById(id); }
  function removeBanner(){ var b=document.getElementById('gm-cookies'); if(b){ b.remove(); } bannerVisible=false; }

  // Consent Mode v2: defaults immediately (before GTM)
  function consentDefault(c){
    gtag('consent', 'default', {
      'preferences_storage': c.preferences ? 'granted' : 'denied',
      'functionality_storage': c.preferences ? 'granted' : 'denied',
      'security_storage': c.preferences ? 'granted' : 'denied',
      'analytics_storage': c.statistics ? 'granted' : 'denied',
      'ad_storage': c.marketing ? 'granted' : 'denied',
      'ad_user_data': c.marketing ? 'granted' : 'denied',
      'ad_personalization': c.marketing ? 'granted' : 'denied',
      'personalization_storage': c.marketing ? 'granted' : 'denied'
    });
  }
  function consentUpdate(c){ gtag('consent', 'update', {
      preferences_storage: c.preferences ? 'granted' : 'denied',
      functionality_storage: c.preferences ? 'granted' : 'denied',
      security_storage: c.preferences ? 'granted' : 'denied',
      analytics_storage: c.statistics ? 'granted' : 'denied',
      ad_storage: c.marketing ? 'granted' : 'denied',
      ad_user_data: c.marketing ? 'granted' : 'denied',
      ad_personalization: c.marketing ? 'granted' : 'denied',
      personalization_storage: c.marketing ? 'granted' : 'denied'
  }); }

  function loadGTM(){ if(!GTM_ID) return; (function(w,d,s,l,i){ w[l]=w[l]||[]; w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'}); var f=d.getElementsByTagName(s)[0], j=d.createElement(s), dl=l!='dataLayer'?'&l='+l:''; j.async=true; j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl; f.parentNode.insertBefore(j,f); })(window,document,'script','dataLayer',GTM_ID); }

  function attachOpeners(){
    document.querySelectorAll('[data-action="editCookieSettings"]').forEach(function(a){ a.addEventListener('click', function(e){ e.preventDefault(); showBanner(); }); });
  }

  // Boot sequence
  document.addEventListener('DOMContentLoaded', function(){
    var c = getConsent();
    if (!c || Object.keys(c).length===0 || options.visibility==='always') { showBanner(); }
    // Always set defaults before GTM load
    consentDefault(c || {preferences:false,statistics:false,marketing:false});
    loadGTM();
    attachOpeners();
  });

  // Public API
  w.GMCookieManager = {
    init: function(gtm, opts){ if(gtm){ GTM_ID = gtm; } if(opts){ options = deepMerge(options, opts); } },
    openCookieBar: function(){ showBanner(); }
  };

})(window);