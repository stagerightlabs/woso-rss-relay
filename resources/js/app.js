/*
  Copy buttons are rendered hidden and revealed here, so that nothing dead
  shows without JavaScript or without clipboard access.
*/
const status = document.querySelector("[data-copy-status]");

if (navigator.clipboard) {
    document.querySelectorAll("button[data-copy]").forEach((button) => {
        const icon = button.querySelector("[data-icon-copy]");
        const check = button.querySelector("[data-icon-copied]");
        let timeout;

        const show = (copied) => {
            icon.classList.toggle("hidden", copied);
            check.classList.toggle("hidden", !copied);
            button.classList.toggle("bg-accent", copied);
            button.classList.toggle("text-paper", copied);
            button.classList.toggle("text-quiet", !copied);
            status.textContent = copied ? "Copied" : "";
        };

        button.addEventListener("click", async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
            } catch {
                return;
            }

            show(true);
            clearTimeout(timeout);
            timeout = setTimeout(() => show(false), 1500);
        });

        button.hidden = false;
    });
}
