// Catalog functionality
function initCatalog() {
    console.log('Инициализация каталога...');

    const productsGrid = document.getElementById('productsGrid');
    const searchInput = document.getElementById('searchInput');
    const categoryFilter = document.getElementById('categoryFilter');
    const sortSelect = document.getElementById('sortSelect');

    // Sample products data
    const products = [
        {
            id: 1,
            name: 'Визитки',
            category: 'visiting-cards',
            description: 'Стандартные визитки 90x50мм',
            price: 500,
            popular: true,
            type: 'visiting-card',
            image: 'id-card',
            imageUrl: 'https://images.unsplash.com/photo-1561070791-2526d30994b5?w=400&h=300&fit=crop'
        },
        {
            id: 2,
            name: 'Листовки А4',
            category: 'flyers',
            description: 'Листовки формата А4',
            price: 1200,
            popular: true,
            type: 'flyer',
            image: 'file-alt',
            imageUrl: 'https://images.unsplash.com/photo-1586953208448-b95a79798f07?w=400&h=300&fit=crop'
        },
        {
            id: 3,
            name: 'Брошюры А5',
            category: 'booklets',
            description: 'Брошюры с цветной печатью',
            price: 2500,
            popular: false,
            type: 'booklet',
            image: 'book',
            imageUrl: 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=400&h=300&fit=crop'
        },
        {
            id: 4,
            name: 'Плакаты А3',
            category: 'posters',
            description: 'Яркие плакаты для мероприятий',
            price: 800,
            popular: true,
            type: 'poster',
            image: 'image',
            imageUrl: 'https://images.unsplash.com/photo-1611224923853-80b023f02d71?w=400&h=300&fit=crop'
        },
        {
            id: 5,
            name: 'Бланки',
            category: 'forms',
            description: 'Фирменные бланки организации',
            price: 1500,
            popular: false,
            type: 'form',
            image: 'file-contract',
            imageUrl: 'https://images.unsplash.com/photo-1450101499163-c8848c66ca85?w=400&h=300&fit=crop'
        },
        {
            id: 6,
            name: 'Конверты',
            category: 'envelopes',
            description: 'Конверты разных размеров',
            price: 600,
            popular: false,
            type: 'envelope',
            image: 'envelope',
            imageUrl: 'https://images.unsplash.com/photo-1600298881974-6be191202aab?w=400&h=300&fit=crop'
        },
        {
            id: 7,
            name: 'Календари',
            category: 'calendars',
            description: 'Настенные и карманные календари',
            price: 2000,
            popular: true,
            type: 'calendar',
            image: 'calendar',
            imageUrl: 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400&h=300&fit=crop'
        },
        {
            id: 8,
            name: 'Бейджи',
            category: 'badges',
            description: 'Бейджи для сотрудников',
            price: 400,
            popular: false,
            type: 'badge',
            image: 'id-badge',
            imageUrl: 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=400&h=300&fit=crop'
        }
    ];

    // Render products
    function renderProducts(productsToRender) {
        if (!productsGrid) return;

        productsGrid.innerHTML = '';

        if (productsToRender.length === 0) {
            productsGrid.innerHTML = '<p class="no-products">Товары не найдены</p>';
            return;
        }

        productsToRender.forEach(product => {
            const productCard = document.createElement('div');
            productCard.className = 'product-card';
            productCard.innerHTML = `
                <div class="product-image">
                    ${product.imageUrl ? 
                        `<img src="${product.imageUrl}" alt="${product.name}" loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                         <div class="product-image-fallback" style="display: none;">
                            <i class="fas fa-${product.image}"></i>
                         </div>` :
                        `<div class="product-image-fallback">
                            <i class="fas fa-${product.image}"></i>
                         </div>`
                    }
                </div>
                <div class="product-info">
                    <h3>${product.name}</h3>
                    <p>${product.description}</p>
                    <div class="product-price">
                        <span class="price">от ${formatPrice(product.price)}</span>
                        <button class="btn btn-primary btn-calculate" data-id="${product.id}">
                            Рассчитать
                        </button>
                    </div>
                </div>
            `;
            productsGrid.appendChild(productCard);
        });

        // Add event listeners to calculate buttons
        document.querySelectorAll('.btn-calculate').forEach(button => {
            button.addEventListener('click', function () {
                const productId = parseInt(this.getAttribute('data-id'));
                const product = products.find(p => p.id === productId);
                if (product) {
                    // Redirect to calculator with product pre-selected
                    window.location.href = `calculator.html?product=${product.type}`;
                }
            });
        });
    }

    // Filter and sort products
    function filterAndSortProducts() {
        let filteredProducts = [...products];

        // Apply search filter
        const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
        if (searchTerm) {
            filteredProducts = filteredProducts.filter(product =>
                product.name.toLowerCase().includes(searchTerm) ||
                product.description.toLowerCase().includes(searchTerm)
            );
        }

        // Apply category filter
        const category = categoryFilter ? categoryFilter.value : 'all';
        if (category !== 'all') {
            filteredProducts = filteredProducts.filter(product =>
                product.category === category
            );
        }

        // Apply sorting
        const sortBy = sortSelect ? sortSelect.value : 'popular';
        switch (sortBy) {
            case 'price-low':
                filteredProducts.sort((a, b) => a.price - b.price);
                break;
            case 'price-high':
                filteredProducts.sort((a, b) => b.price - a.price);
                break;
            case 'name':
                filteredProducts.sort((a, b) => a.name.localeCompare(b.name));
                break;
            case 'popular':
            default:
                filteredProducts.sort((a, b) => {
                    if (a.popular && !b.popular) return -1;
                    if (!a.popular && b.popular) return 1;
                    return a.name.localeCompare(b.name);
                });
                break;
        }

        renderProducts(filteredProducts);
    }

    // Helper functions
    function formatPrice(price) {
        return new Intl.NumberFormat('ru-RU').format(price) + ' ₽';
    }

    // Event listeners
    if (searchInput) {
        searchInput.addEventListener('input', filterAndSortProducts);
    }

    if (categoryFilter) {
        categoryFilter.addEventListener('change', filterAndSortProducts);
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', filterAndSortProducts);
    }

    // Initial render
    renderProducts(products);
    console.log('Каталог инициализирован');
}