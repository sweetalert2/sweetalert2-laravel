@use('SweetAlert2\Laravel\Swal')
@php($isPrivate = isset($private) && $private)
<script type="module">
  const getSweetAlert2 = async () => {
    // If SweetAlert2 is already loaded, use it
    if (window.Swal) {
      return window.Swal;
    }

    // Otherwise, dynamically import it from CDN
    try {
      return (await import('https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.esm.all.min.js')).default;
    }

    // Fallback in case of an error (e.g., network issues)
    catch (error) {
      console.error('Failed to load SweetAlert2:', error);
      return { fire: () => {} };
    }
  };

  const isValidCallback = callback =>
    /^\s*(?:async\s+)?function\b|^\s*(?:async\s*)?\([^)]*\)\s*=>|^\s*(?:async\s*)?[A-Za-z_$][A-Za-z0-9_$]*\s*=>/.test(callback);

  if (!window.Echo) {
    console.warn('SweetAlert2 broadcast: window.Echo is not defined. Make sure Laravel Echo is configured to receive broadcast notifications.');
  } else {
    @if ($isPrivate)
    const echoChannel = window.Echo.private(@json($channel));
    @else
    const echoChannel = window.Echo.channel(@json($channel));
    @endif

    const eventName = @json('.' . Swal::SESSION_KEY);

    // This script can run more than once on the same page, e.g. with wire:navigate: keep a single listener
    echoChannel.stopListening(eventName);
    echoChannel.listen(eventName, async (options) => {
      if (!options || typeof options !== 'object') {
        return;
      }
      window.Swal = window.Swal || await getSweetAlert2();

      const swalOptions = { ...options };

      // Handle callbacks in broadcast events
      const callbackOptions = @json(Swal::CALLBACK_OPTIONS);

      callbackOptions.forEach(callback => {
        if (typeof swalOptions[callback] === 'string') {
          if (!isValidCallback(swalOptions[callback])) {
            delete swalOptions[callback];
            return;
          }

          try {
            // Sanitize callback to prevent XSS (escape closing script/style tags)
            const sanitized = swalOptions[callback]
              .replace(/<\/script/gi, '<\\/script')
              .replace(/<\/style/gi, '<\\/style');
            // Convert string to function (only for callbacks set by PHP backend, not user input)
            swalOptions[callback] = new Function('return ' + sanitized)();
          } catch (e) {
            console.error(`Failed to parse ${callback} callback:`, e);
            delete swalOptions[callback];
          }
        }
      });

      window.Swal.fire(swalOptions);
    });
  }
</script>
