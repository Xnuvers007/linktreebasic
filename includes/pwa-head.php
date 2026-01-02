<!-- PWA Head Include -->
<!-- Add this to your HTML <head> section -->

<!-- PWA Meta Tags -->
<meta name="application-name" content="Bio Link App">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="BioLink">
<meta name="mobile-web-app-capable" content="yes">
<meta name="theme-color" content="#6366f1">

<!-- Manifest -->
<link rel="manifest" href="/manifest.json">

<!-- Apple Touch Icons -->
<link rel="apple-touch-icon" sizes="72x72" href="/assets/icon-72.png">
<link rel="apple-touch-icon" sizes="96x96" href="/assets/icon-96.png">
<link rel="apple-touch-icon" sizes="128x128" href="/assets/icon-128.png">
<link rel="apple-touch-icon" sizes="144x144" href="/assets/icon-144.png">
<link rel="apple-touch-icon" sizes="152x152" href="/assets/icon-152.png">
<link rel="apple-touch-icon" sizes="192x192" href="/assets/icon-192.png">
<link rel="apple-touch-icon" sizes="384x384" href="/assets/icon-384.png">
<link rel="apple-touch-icon" sizes="512x512" href="/assets/icon-512.png">

<!-- Favicon -->
<link rel="icon" type="image/png" sizes="32x32" href="/assets/icon-32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/assets/icon-16.png">
<link rel="shortcut icon" href="/favicon.ico">

<!-- Microsoft Tiles -->
<meta name="msapplication-TileColor" content="#6366f1">
<meta name="msapplication-TileImage" content="/assets/icon-144.png">
<meta name="msapplication-config" content="/browserconfig.xml">

<!-- Service Worker Registration Script -->
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/sw.js')
      .then(registration => {
        console.log('SW registered: ', registration);
      })
      .catch(registrationError => {
        console.log('SW registration failed: ', registrationError);
      });
  });
}

// PWA Install Prompt
let deferredPrompt;
window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault();
  deferredPrompt = e;
  // Show install button (you can customize this)
  showInstallPromotion();
});

function showInstallPromotion() {
  // You can show a custom install button here
  console.log('PWA can be installed');
}

// Optional: Show install button
function installPWA() {
  if (deferredPrompt) {
    deferredPrompt.prompt();
    deferredPrompt.userChoice.then((choiceResult) => {
      if (choiceResult.outcome === 'accepted') {
        console.log('User accepted the install prompt');
      }
      deferredPrompt = null;
    });
  }
}
</script>
