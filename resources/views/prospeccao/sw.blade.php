self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });
self.addEventListener('push', function (e) {
    var d = {};
    try { d = e.data ? e.data.json() : {}; } catch (_) {}
    e.waitUntil(self.registration.showNotification(d.titulo || 'Hora de prospectar', {
        body: d.texto || 'Tem lead para chamar hoje.', tag: 'prospeccao', renotify: true,
        icon: '/images/prospeccao/icone-192.png', vibrate: [200, 100, 200]
    }));
});
self.addEventListener('notificationclick', function (e) {
    e.notification.close();
    e.waitUntil(self.clients.matchAll({ type: 'window' }).then(function (j) {
        for (var i = 0; i < j.length; i++) if ('focus' in j[i]) return j[i].navigate('/prospeccao/hoje').then(function (c) { return (c || j[i]).focus(); });
        return self.clients.openWindow('/prospeccao/hoje');
    }));
});
