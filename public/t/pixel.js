(function() {
  'use strict';

  // 1. Visitor ID: read from localStorage, fallback to cookie, fallback to generate
  function getOrCreateVid() {
    var vid = localStorage.getItem('_vid');
    if (!vid) {
      // try reading from cookie
      var match = document.cookie.match(/_vid=([^;]+)/);
      vid = match ? match[1] : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
        var r = Math.random() * 16 | 0;
        return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
      });
      localStorage.setItem('_vid', vid);
      document.cookie = '_vid=' + vid + ';max-age=31536000;path=/;SameSite=Lax';
    }
    return vid;
  }

  // 2. Read tid from URL query string
  function getTid() {
    var params = new URLSearchParams(window.location.search);
    return params.get('tid') || '';
  }

  // 3. Track scroll depth (0-100%)
  var maxScroll = 0;
  function getScrollDepth() {
    var scrollTop = window.scrollY || document.documentElement.scrollTop;
    var docHeight = document.documentElement.scrollHeight - window.innerHeight;
    var pct = docHeight > 0 ? Math.round((scrollTop / docHeight) * 100) : 0;
    maxScroll = Math.max(maxScroll, pct);
    return maxScroll;
  }
  window.addEventListener('scroll', getScrollDepth, { passive: true });

  // 4. Send beacon
  var BEACON_URL = '{BEACON_URL}'; // replaced by PHP when pixel.js is served
  var startTime = Date.now();
  var vid = getOrCreateVid();
  var tid = getTid();

  function sendPing(action) {
    if (!navigator.sendBeacon) return;
    var payload = JSON.stringify({
      action: action,
      tid: tid,
      visitor_id: vid,
      page_url: window.location.href,
      page_title: document.title,
      time_spent_seconds: Math.round((Date.now() - startTime) / 1000),
      scroll_depth_pct: getScrollDepth(),
      referrer: document.referrer
    });
    navigator.sendBeacon(BEACON_URL, new Blob([payload], { type: 'application/json' }));
  }

  // 5. Initial pageview ping
  sendPing('pageview');

  // 6. Heartbeat every 10 seconds
  var heartbeatInterval = setInterval(function() { sendPing('heartbeat'); }, 10000);

  // 7. Final ping on page leave
  document.addEventListener('visibilitychange', function() {
    if (document.visibilityState === 'hidden') {
      clearInterval(heartbeatInterval);
      sendPing('final');
    }
  });

})();
