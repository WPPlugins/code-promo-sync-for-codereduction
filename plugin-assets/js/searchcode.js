document.addEventListener('DOMContentLoaded', function () {
    const searchContainers = document.querySelectorAll('.cps-search-container');

    searchContainers.forEach(container => {
        const searchInput = container.querySelector('.cps-search-input');
        const resultsContainer = container.querySelector('.cps-search-results');

        searchInput.addEventListener('input', function () {
            const query = searchInput.value;

            if (query.length < 3) {
                resultsContainer.innerHTML = '';
                return;
            }

            fetch(searchURI + `?query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    resultsContainer.innerHTML = '';
                    data.forEach(item => {
                        const li = document.createElement('li');
                        const link = document.createElement('a');
                        link.href = item.url;
                        link.textContent = item.name;
                        li.appendChild(link);
                        resultsContainer.appendChild(li);
                    });
                });
        });
    });
});
