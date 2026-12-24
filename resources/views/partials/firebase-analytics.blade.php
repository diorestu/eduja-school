@php
    $firebaseConfig = array_filter([
        'apiKey' => config('services.firebase.web_api_key'),
        'authDomain' => config('services.firebase.auth_domain'),
        'projectId' => config('services.firebase.project_id'),
        'storageBucket' => config('services.firebase.storage_bucket'),
        'messagingSenderId' => config('services.firebase.messaging_sender_id'),
        'appId' => config('services.firebase.app_id'),
        'measurementId' => config('services.firebase.measurement_id'),
    ], fn ($value) => filled($value));
@endphp
@if(filled($firebaseConfig['apiKey'] ?? null) && filled($firebaseConfig['appId'] ?? null))
<script type="module">
    import { initializeApp } from "https://www.gstatic.com/firebasejs/13.5.1/firebase-app.js";
    import { getAnalytics, isSupported } from "https://www.gstatic.com/firebasejs/13.5.1/firebase-analytics.js";

    const firebaseConfig = @js($firebaseConfig);

    const app = initializeApp(firebaseConfig);
    if (await isSupported()) {
        getAnalytics(app);
    }
</script>
@endif
