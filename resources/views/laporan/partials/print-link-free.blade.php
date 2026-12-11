<style>
    @media print {
        .amount-link,
        .account-amount-link {
            text-decoration: none !important;
        }
    }
</style>
<script>
    (() => {
        let replacements = [];

        window.addEventListener('beforeprint', () => {
            if (replacements.length > 0) {
                return;
            }

            document.querySelectorAll('a.amount-link, a.account-amount-link').forEach(link => {
                const text = document.createElement('span');
                text.className = link.className;
                text.style.cssText = link.style.cssText;
                link.childNodes.forEach(child => text.appendChild(child.cloneNode(true)));
                replacements.push({ link, text });
                link.replaceWith(text);
            });
        });

        window.addEventListener('afterprint', () => {
            replacements.forEach(({ link, text }) => text.replaceWith(link));
            replacements = [];
        });
    })();
</script>
