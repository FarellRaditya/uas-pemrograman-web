(function () {
    // Ambil pilihan tema yang tersimpan; jika belum ada, ikuti pengaturan perangkat
    var simpan = null;
    try { simpan = localStorage.getItem("tema"); } catch (e) {}

    var tema = simpan ||
        (window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light");
    document.documentElement.setAttribute("data-theme", tema);

    document.addEventListener("DOMContentLoaded", function () {
        var tombol = document.createElement("button");
        tombol.type = "button";
        tombol.className = "btn-tema";

        function perbaruiLabel() {
            var gelap = document.documentElement.getAttribute("data-theme") === "dark";
            tombol.textContent = gelap ? "Mode Terang" : "Mode Gelap";
        }
        perbaruiLabel();

        tombol.addEventListener("click", function () {
            var gelap = document.documentElement.getAttribute("data-theme") === "dark";
            var baru = gelap ? "light" : "dark";
            document.documentElement.setAttribute("data-theme", baru);
            try { localStorage.setItem("tema", baru); } catch (e) {}
            perbaruiLabel();
        });

        // Masuk ke navigasi header; kalau tidak ada header, melayang di pojok kanan atas
        var nav = document.querySelector("header nav");
        if (nav) {
            nav.appendChild(tombol);
        } else {
            tombol.classList.add("melayang");
            document.body.appendChild(tombol);
        }
    });
})();
