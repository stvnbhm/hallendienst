(function () {
    "use strict";

    var html5QrCode = null;
    var scannerRunning = false;
    var isProcessing = false;
    var resetTimer = null;
    var lastScan = "";
    var mobileDevice = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)
        || (navigator.maxTouchPoints > 1 && /Macintosh/i.test(navigator.userAgent));

    function whenLayoutReady(callback) {
        requestAnimationFrame(function () {
            requestAnimationFrame(callback);
        });
    }

    function updateClock() {
        var now = new Date();
        $("#self-checkin-clock").text(
            now.toLocaleTimeString("de-DE", { hour: "2-digit", minute: "2-digit" })
        );
    }

    function setStatus(state, title, message) {
        var icons = {
            ready: "○",
            processing: "…",
            success: "✓",
            error: "✕"
        };
        $("#infocard").attr("data-state", state);
        $("#status-icon").text(icons[state] || "○");
        $("#infotitel").text(title);
        $("#qrinfo").text(message);
        $("#status-hint-ready").toggle(state === "ready");
        $("#scan-headline").text(state === "ready" ? "QR-Code scannen" : "Scanner pausiert");
        $("#scan-subline").text(
            state === "ready" ? "QR-Code vor die Kamera halten" : "Gleich geht es weiter …"
        );
        $("#scanner-paused").toggleClass("is-visible", state !== "ready");
    }

    function scheduleReset(ms) {
        if (resetTimer) {
            clearTimeout(resetTimer);
        }
        resetTimer = setTimeout(abbruch, ms);
    }

    function abbruch() {
        if (resetTimer) {
            clearTimeout(resetTimer);
            resetTimer = null;
        }
        lastScan = "";
        isProcessing = false;
        $("#qr-reader-results").val("");
        setStatus("ready", "Bereit", "QR-Code vorhalten");
        startScanner().catch(function (err) {
            setStatus("error", "Technischer Fehler", err.message || "Scanner konnte nicht neu starten");
        });
    }

    function pickCamera(cameras) {
        if (!cameras || !cameras.length) {
            return null;
        }
        for (var i = 0; i < cameras.length; i++) {
            if (/back|rear|environment|hinten/i.test(cameras[i].label || "")) {
                return cameras[i].id;
            }
        }
        return cameras[0].id;
    }

    function scannerConfig(cameraId) {
        var config = {
            fps: 10,
            disableFlip: false,
            videoConstraints: cameraId
                ? { deviceId: { exact: cameraId }, width: { ideal: 1280 }, height: { ideal: 720 } }
                : { facingMode: "environment", width: { ideal: 1280 }, height: { ideal: 720 } }
        };

        if (!mobileDevice) {
            config.qrbox = function (viewfinderWidth, viewfinderHeight) {
                var edge = Math.floor(Math.min(viewfinderWidth, viewfinderHeight) * 0.72);
                edge = Math.max(180, Math.min(edge, 300));
                return { width: edge, height: edge };
            };
        }

        return config;
    }

    function stopScanner() {
        if (!html5QrCode || !scannerRunning) {
            return Promise.resolve();
        }
        return html5QrCode.stop().then(function () {
            scannerRunning = false;
        }).catch(function () {
            scannerRunning = false;
        });
    }

    function startScannerWithCamera(cameraId) {
        return stopScanner().then(function () {
            if (!html5QrCode) {
                html5QrCode = new Html5Qrcode("qr-reader");
            }

            var cameraConfig = cameraId || { facingMode: "environment" };
            return html5QrCode.start(
                cameraConfig,
                scannerConfig(cameraId),
                onScanSuccess,
                function () {}
            ).then(function () {
                scannerRunning = true;
            });
        });
    }

    function startScanner() {
        if (!window.Html5Qrcode) {
            setStatus("error", "Technischer Fehler", "Scanner-Bibliothek nicht geladen");
            return Promise.reject(new Error("Html5Qrcode missing"));
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus("error", "Technischer Fehler", "Kamera nur über HTTPS oder localhost verfügbar");
            return Promise.reject(new Error("getUserMedia missing"));
        }

        return Html5Qrcode.getCameras().then(function (cameras) {
            if (!cameras || cameras.length === 0) {
                if (mobileDevice) {
                    return startScannerWithCamera(null);
                }
                setStatus("error", "Technischer Fehler", "Keine Kamera gefunden");
                return Promise.reject(new Error("No cameras"));
            }
            return startScannerWithCamera(pickCamera(cameras));
        });
    }

    function handleScanResult(ret) {
        if (ret.ok !== true) {
            setStatus("error", "Fehler", ret.err || ret.info || "Check-in nicht möglich");
            scheduleReset(5000);
            return;
        }

        if (ret.art === "co") {
            setStatus("success", "Erfolgreich ausgecheckt", "Auf Wiedersehen");
        } else {
            setStatus("success", "Erfolgreich eingecheckt", "Willkommen im Kletterdom");
        }
        scheduleReset(3000);
    }

    function onScanSuccess(qrCodeMessage) {
        if (isProcessing || qrCodeMessage === lastScan) {
            return;
        }

        lastScan = qrCodeMessage;
        isProcessing = true;
        $("#qr-reader-results").val(qrCodeMessage);
        setStatus("processing", "Code wird geprüft …", "Bitte kurz warten");

        stopScanner().finally(function () {
            $.ajax({
                url: "php/controller.php",
                type: "POST",
                dataType: "json",
                data: {
                    act: "SCH",
                    qr: qrCodeMessage
                },
                success: function (ret) {
                    handleScanResult(ret || {});
                },
                error: function () {
                    setStatus("error", "Technischer Fehler", "Verbindung fehlgeschlagen");
                    scheduleReset(5000);
                }
            });
        });
    }

    $(function () {
        updateClock();
        setInterval(updateClock, 1000);
        setStatus("ready", "Bereit", "QR-Code vorhalten");
        whenLayoutReady(function () {
            startScanner().catch(function (err) {
                if (err && err.message) {
                    return;
                }
                setStatus("error", "Technischer Fehler", "Kamerazugriff verweigert oder nicht verfügbar");
            });
        });
    });
})();
