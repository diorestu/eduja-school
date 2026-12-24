<script type="module">
    import { initializeApp } from "https://www.gstatic.com/firebasejs/13.5.1/firebase-app.js";
    import { getAnalytics, isSupported } from "https://www.gstatic.com/firebasejs/13.5.1/firebase-analytics.js";

    const firebaseConfig = {
        apiKey: "AIzaSyA8v2zv1mzwji4gvjR85eLfXiuPrHx0pS4",
        authDomain: "eduja-b9692.firebaseapp.com",
        projectId: "eduja-b9692",
        storageBucket: "eduja-b9692.firebasestorage.app",
        messagingSenderId: "653777173282",
        appId: "1:653777173282:web:32e83a881a69fc9ae6037b",
        measurementId: "G-E92YW11N58",
    };

    const app = initializeApp(firebaseConfig);
    if (await isSupported()) {
        getAnalytics(app);
    }
</script>
