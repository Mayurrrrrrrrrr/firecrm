/**
 * FireCRM Application Logic
 */

// Copy to clipboard utility
function copyToClipboard(elementId) {
    var copyText = document.getElementById(elementId);
    copyText.select();
    copyText.setSelectionRange(0, 99999); /* For mobile devices */
    document.execCommand("copy");
    
    // Optional: show a quick tooltip or change button text
    var btn = copyText.nextElementSibling;
    var originalText = btn.innerText;
    btn.innerText = "Copied!";
    setTimeout(function() {
        btn.innerText = originalText;
    }, 2000);
}

// Vanilla JS Sortable Tables
document.addEventListener('DOMContentLoaded', function() {
    const tables = document.querySelectorAll('table.sortable');
    
    tables.forEach(table => {
        const headers = table.querySelectorAll('thead th');
        headers.forEach((header, index) => {
            header.classList.add('sortable-header');
            header.addEventListener('click', () => {
                const tbody = table.querySelector('tbody');
                const rows = Array.from(tbody.querySelectorAll('tr'));
                
                // Determine sort direction
                let asc = header.getAttribute('data-asc') === 'true';
                header.setAttribute('data-asc', !asc);
                
                rows.sort((a, b) => {
                    const aCol = a.querySelectorAll('td')[index];
                    const bCol = b.querySelectorAll('td')[index];
                    
                    if (!aCol || !bCol) return 0;
                    
                    const aText = aCol.innerText.trim();
                    const bText = bCol.innerText.trim();
                    
                    // Basic numeric sort if values are numbers
                    const aNum = parseFloat(aText.replace(/,/g, '').replace(/%/g, ''));
                    const bNum = parseFloat(bText.replace(/,/g, '').replace(/%/g, ''));
                    
                    if (!isNaN(aNum) && !isNaN(bNum)) {
                        return asc ? aNum - bNum : bNum - aNum;
                    }
                    
                    return asc ? aText.localeCompare(bText) : bText.localeCompare(aText);
                });
                
                rows.forEach(row => tbody.appendChild(row));
            });
        });
    });
});
