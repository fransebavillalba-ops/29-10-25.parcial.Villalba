// assets/js/menu.js
// Carga de catalogo con API y fallback local.
// Estructura esperada por app.js: { id, nombre, categoria, desc, precio, img }

// Fallback local inmediato para que la pagina no quede vacia si la API no responde.
let MENU = [
  { id: 1, nombre: "Cheese Burger", categoria: "Burgers", desc: "Carne 120g, cheddar, pan brioche", precio: 3500.00, img: "img/cheese.jpg" },
  { id: 2, nombre: "Doble Bacon",   categoria: "Burgers", desc: "Doble carne, bacon, cheddar",    precio: 5200.00, img: "img/doble.jpg"   },
  { id: 3, nombre: "Gaseosa 500ml", categoria: "Bebidas", desc: "Sabor a eleccion",                precio: 1200.00, img: "img/soda.jpg"    },
  { id: 4, nombre: "Papas fritas",  categoria: "Acompanamientos", desc: "Porcion individual",      precio: 1500.00, img: "img/fries.jpg"   }
];

(async function loadFromAPI(){
  try {
    const res = await fetch('/api/productos.php', {headers:{'Accept':'application/json'}});
    if(!res.ok) throw new Error('api error');
    const data = await res.json();
    if(!data || !Array.isArray(data.items) || data.items.length === 0) return;
    // Mapear respuesta de la API al formato que usa el front
    MENU = data.items.map(it => ({
      id: Number(it.id),
      nombre: it.nombre,
      categoria: (it.categoria && it.categoria.nombre) ? it.categoria.nombre : '',
      desc: it.descripcion || '',
      precio: Number(it.precio),
      img: it.imagen || ''
    }));
    // Re-render si las funciones globales existen
    if (typeof renderTabla === 'function') renderTabla();
    if (typeof renderCards === 'function') renderCards();
    if (typeof renderProducto === 'function') renderProducto();
    // Notificar por si alguien escucha
    document.dispatchEvent(new CustomEvent('menu-updated', {detail:{count: MENU.length}}));
  } catch (e) {
    // Silencioso: mantiene el fallback local
    // console.warn('No se pudo cargar catalogo desde API', e);
  }
})();
