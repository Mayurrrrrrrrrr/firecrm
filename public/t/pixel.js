/**
 * FireCRM On-Site Tracking Snippet
 */
(function() {
    var config = {
        beaconUrl: 'http://80.225.237.21/firecrm/public/t/beacon.php',
        heartbeatInterval: 10000 // 10 seconds
    };

    // Helper: Read query param
    function getQueryParam(name) {
        var match = RegExp('[?&]' + name + '=([^&]*)').exec(window.location.search);
        return match && decodeURIComponent(match[1].replace(/\+/g, ' '));
    }

    // Helper: Get or Generate UUID
    function getVisitorId() {
        var vid = localStorage.getItem('_vid');
        if (!vid) {
            // Check cookie
            var match = document.cookie.match(new RegExp('(^| )_vid=([^;]+)'));
            if (match) vid = match[2];
        }
        if (!vid) {
            // Generate pseudo UUID
            vid = 'v_' + Math.random().toString(36).substring(2) + Date.now().toString(36);
        }
        localStorage.setItem('_vid', vid);
        document.cookie = "_vid=" + vid + "; path=/; max-age=31536000";
        return vid;
    }

    var tid = getQueryParam('tid') || '';
    var vid = getVisitorId();
    var pvid = null;
    var startTime = Date.now();
    var maxScroll = 0;

    // Track max scroll depth
    window.addEventListener('scroll', function() {
        var h = document.documentElement;
        var b = document.body;
        var st = 'scrollTop', sh = 'scrollHeight';
        var pct = Math.round((h[st]||b[st]) / ((h[sh]||b[sh]) - h.clientHeight) * 100);
        if (pct > maxScroll) maxScroll = pct > 100 ? 100 : pct;
    });

    // Send payload using beacon API or XHR
    function sendPayload(payload, callback) {
        if (navigator.sendBeacon) {
            // sendBeacon returns true if queued successfully, but doesn't handle responses
            // For pageview we need the response to get pvid, so we use XHR for pageview
            if (payload.action === 'pageview') {
                var xhr = new XMLHttpRequest();
                xhr.open('POST', config.beaconUrl, true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.onload = function() {
                    if (xhr.status === 200 && callback) {
                        try {
                            var res = JSON.parse(xhr.responseText);
                            callback(res);
                        } catch(e){}
                    }
                };
                xhr.send(JSON.stringify(payload));
            } else {
                navigator.sendBeacon(config.beaconUrl, JSON.stringify(payload));
            }
        } else {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', config.beaconUrl, true);
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.send(JSON.stringify(payload));
        }
    }

    // 1. Initial Pageview
    var pvPayload = {
        action: 'pageview',
        tid: tid,
        visitor_id: vid,
        url: window.location.href,
        title: document.title,
        referrer: document.referrer
    };

    sendPayload(pvPayload, function(res) {
        if (res && res.pvid) {
            pvid = res.pvid;
        }
    });

    // 2. Heartbeat Ping
    function sendHeartbeat() {
        if (!pvid) return;
        var timeSpent = Math.floor((Date.now() - startTime) / 1000);
        sendPayload({
            action: 'heartbeat',
            pvid: pvid,
            time_spent: timeSpent,
            scroll_depth: maxScroll
        });
    }

    setInterval(sendHeartbeat, config.heartbeatInterval);

    // 3. Final Ping on exit
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'hidden') {
            sendHeartbeat();
        }
    });
})();
