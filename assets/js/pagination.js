document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll(".pagination").forEach(pagination => {
        pagination.querySelectorAll("[data-page]").forEach(button => {
            button.addEventListener("click", () => {
                if (button.disabled) {
                    return;
                }

                const page = button.dataset.page;
                const pageParam = pagination.dataset.pageParam || "page";

                const url = new URL(window.location.href);

                url.searchParams.set(pageParam, page);

                window.location.href = url.toString();
            });
        });
    });
});