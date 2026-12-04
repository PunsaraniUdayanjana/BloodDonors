
document.addEventListener("DOMContentLoaded", async () => {

    // =========================================
    // 1. GET MUSIC PLAYER CONTAINER
    // =========================================

    const playerContainer = document.getElementById("music-player");

    if (!playerContainer) return;


    // =========================================
    // 2. LOAD MUSIC PLAYER HTML COMPONENT
    // =========================================

    try {

        const response = await fetch("../components/music-player.html");

        if (!response.ok) {
            throw new Error("Music player could not be loaded");
        }

        playerContainer.innerHTML = await response.text();

    } catch (error) {

        console.error("Music Player Error:", error);
        return;

    }


    // =========================================
    // 3. GET MUSIC PLAYER ELEMENTS
    // =========================================

    const music = document.getElementById("background-music");
    const toggleButton = document.getElementById("music-toggle");

    if (!music || !toggleButton) return;


    // =========================================
    // 4. DEFINE STORAGE KEYS
    // =========================================

    const TIME_KEY = "musicCurrentTime";
    const PREFERENCE_KEY = "musicPreference";


    // =========================================
    // 5. SET DEFAULT MUSIC SETTINGS
    // =========================================

    // Default Volume
    music.volume = 0.2;

    // Music Preference
    let musicEnabled = localStorage.getItem(PREFERENCE_KEY) !== "off";

    let positionRestored = false;


    // =========================================
    // 6. SAVE CURRENT MUSIC POSITION
    // =========================================

    function saveMusicPosition() {

        if (Number.isFinite(music.currentTime)) {

            sessionStorage.setItem(
                TIME_KEY,
                music.currentTime
            );

        }

    }


    // =========================================
    // 7. RESTORE PREVIOUS MUSIC POSITION
    // =========================================

    function restoreMusicPosition() {

        if (positionRestored) return;

        const savedTime = parseFloat(
            sessionStorage.getItem(TIME_KEY) || "0"
        );

        if (
            Number.isFinite(savedTime) &&
            music.duration > 0
        ) {

            music.currentTime = savedTime % music.duration;

        }

        positionRestored = true;

    }


    // =========================================
    // 8. UPDATE MUSIC PLAYER ICON
    // =========================================

    function updateIcon() {

        const isPlaying = !music.paused;

        toggleButton.innerHTML = isPlaying
            ? '<i class="fa-solid fa-volume-high"></i>'
            : '<i class="fa-solid fa-volume-xmark"></i>';

        toggleButton.setAttribute(
            "aria-label",
            isPlaying ? "Turn music off" : "Turn music on"
        );

    }


    // =========================================
    // 9. PLAY BACKGROUND MUSIC
    // =========================================

    async function playMusic() {

        if (!musicEnabled) return;

        try {

            await music.play();

        } catch (error) {

            console.log(
                "Browser blocked automatic music playback."
            );

        }

        updateIcon();

    }


    // =========================================
    // 10. PAUSE BACKGROUND MUSIC
    // =========================================

    function pauseMusic() {

        music.pause();

        saveMusicPosition();

        updateIcon();

    }


    // =========================================
    // 11. RESTORE POSITION AFTER AUDIO LOADS
    // =========================================

    music.addEventListener("loadedmetadata", async () => {

        restoreMusicPosition();

        if (musicEnabled) {

            await playMusic();

        }

    });


    // =========================================
    // 12. HANDLE ALREADY LOADED AUDIO
    // =========================================

    if (music.readyState >= 1) {

        restoreMusicPosition();

        if (musicEnabled) {

            playMusic();

        }

    }


    // =========================================
    // 13. SAVE MUSIC POSITION WHILE PLAYING
    // =========================================

    music.addEventListener(
        "timeupdate",
        saveMusicPosition
    );


    // =========================================
    // 14. SAVE POSITION BEFORE LEAVING PAGE
    // =========================================

    window.addEventListener(
        "pagehide",
        saveMusicPosition
    );


    // =========================================
    // 15. UPDATE ICON WHEN MUSIC STATE CHANGES
    // =========================================

    music.addEventListener("play", updateIcon);

    music.addEventListener("pause", updateIcon);

    updateIcon();


    // =========================================
    // 16. HANDLE MUSIC ON / OFF BUTTON
    // =========================================

    toggleButton.addEventListener("click", async () => {

        musicEnabled = !musicEnabled;

        // Save music preference
        localStorage.setItem(
            PREFERENCE_KEY,
            musicEnabled ? "on" : "off"
        );

        // Play or pause music
        if (musicEnabled) {

            await playMusic();

        } else {

            pauseMusic();

        }

        updateIcon();

    });

});
