const basicStyle = `
body {
    background: linear-gradient(180deg, #ffffff 0%, #f2f2f2 100%);
    color: #222222;
}

.blog-layout {
    display: grid;
    grid-template-columns: 160px minmax(0, 800px) 160px;
    justify-content: center;
    gap: 24px;
    width: 100%;
    margin: 0 auto;
}

.ad-space {
    width: 160px;
    min-height: 600px;
    max-height: 800px;
    background: #f1f1f1;
    border: 1px dashed #aaa;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #777;
    font-size: 12px;
}

main {
    background: #f7f7f8;
    border-radius: 12px;
    padding: 18px;
    background: linear-gradient(
        180deg,
        rgba(255, 255, 255, 0.01),
        rgba(255, 255, 255, 0.005)
    );
    box-shadow: 0 6px 20px rgba(2, 6, 10, 0.6);
}
`;

let inlineMenu = null;
let savedSelection = null;
let activeEditable = null;

function createInlineMenu() {
    if (inlineMenu) return;

    inlineMenu = document.createElement("div");
    inlineMenu.id = "inlineMenu";
    inlineMenu.className = "inline-menu";

    // Formatting buttons
    const formats = [
        { label: "B", command: "bold", title: "Bold" },
        { label: "I", command: "italic", title: "Italic" },
        { label: "U", command: "underline", title: "Underline" }
    ];

    formats.forEach(format => {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.textContent = format.label;
        btn.title = format.title;
        btn.addEventListener("mousedown", e => e.preventDefault());
        btn.addEventListener("click", () => {
            applyInlineFormat(format.command);
        });
        inlineMenu.appendChild(btn);
    });

    // Font family
    const fontSelect = document.createElement("select");

    ["Arial", "Georgia", "Monospace", "Cursive", "Tahoma", "Serif"]
        .forEach(font => {
            const option = document.createElement("option");
            option.value = font;
            option.textContent = font;
            fontSelect.appendChild(option);
        });

    fontSelect.addEventListener("change", () => {
        applyInlineFormat("fontName", fontSelect.value);
    });

    inlineMenu.appendChild(fontSelect);

    // Font size
    const sizeSelect = document.createElement("select");

    [12, 14, 16, 18, 20, 24, 28, 32, 36, 48]
        .forEach(size => {
            const option = document.createElement("option");
            option.value = size;
            option.textContent = size + "px";
            sizeSelect.appendChild(option);
        });

    sizeSelect.addEventListener("change", () => {
        // execCommand fontSize uses values 1-7.
        // Convert its generated font element to a CSS span.
        applyInlineFormat("fontSize", "7");

        const fonts = activeEditable.querySelectorAll('font[size="7"]');

        fonts.forEach(font => {
            const span = document.createElement("span");
            span.style.fontSize = sizeSelect.value + "px";

            while (font.firstChild) {
                span.appendChild(font.firstChild);
            }

            font.replaceWith(span);
        });
    });

    inlineMenu.appendChild(sizeSelect);

    // Text colour
    const colorInput = document.createElement("input");
    colorInput.type = "color";
    colorInput.title = "Text colour";

    colorInput.addEventListener("input", () => {
        applyInlineFormat("foreColor", colorInput.value);
    });

    inlineMenu.appendChild(colorInput);

    document.body.appendChild(inlineMenu);

    // Hide menu when clicking elsewhere
    document.addEventListener("mousedown", event => {
        if (!inlineMenu.contains(event.target)) {
            inlineMenu.style.display = "none";
        }
    });
}

function applyInlineFormat(command, value = null) {
    if (!savedSelection || !activeEditable) return;

    activeEditable.focus();

    const selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(savedSelection);

    document.execCommand("styleWithCSS", false, true);
    document.execCommand(command, false, value);

    // Preserve the updated selection
    if (selection.rangeCount > 0) {
        savedSelection = selection.getRangeAt(0).cloneRange();
    }
}

function showInlineMenu(event, editable) {
    const selection = window.getSelection();

    // Only show the menu when actual text is selected
    if (!selection || selection.isCollapsed ||
        !selection.toString().trim()) {
        return false;
    }

    const range = selection.getRangeAt(0);

    // Make sure the selection belongs to this text block
    if (!editable.contains(range.commonAncestorContainer)) {
        return false;
    }

    createInlineMenu();

    savedSelection = range.cloneRange();
    activeEditable = editable;

    inlineMenu.style.display = "flex";
    inlineMenu.style.position = "fixed";

    // Keep the menu within the viewport
    const menuWidth = 300;
    const menuHeight = 45;

    inlineMenu.style.left =
        Math.min(event.clientX, window.innerWidth - menuWidth - 10) + "px";

    inlineMenu.style.top =
        Math.min(event.clientY, window.innerHeight - menuHeight - 10) + "px";

    return true;
}


function createBlock(type, initial){
  function updateMetadata(t) {
      block.dataset.font = t.style.fontFamily || '';
      block.dataset.size = t.style.fontSize || '';
      block.dataset.bold = t.style.fontWeight || '';
      block.dataset.italic = t.style.fontStyle || '';
      block.dataset.align = t.style.textAlign || '';
  }
  const block = document.createElement('section');
  block.className = 'block';

  block.dataset.block = type;

  const overlay = document.createElement('div');
  overlay.classList.add('overlay');
  overlay.classList.add('hidden');

  const fontSelect = document.createElement('select');
  ['Sans','Serif','Monospace','Cursive','Georgia','Tahoma'].forEach(f=>{
    const opt = document.createElement('option'); opt.value = f; opt.textContent = f; fontSelect.appendChild(opt);
  });
  overlay.appendChild(fontSelect);

  const sizeInput = document.createElement('input');
  sizeInput.type = 'range'; sizeInput.min = 12; sizeInput.max = 48; sizeInput.value = 18;
  overlay.appendChild(sizeInput);

  const boldBtn = document.createElement('button'); boldBtn.textContent = 'B'; boldBtn.style.fontWeight = '700'; overlay.appendChild(boldBtn);
  const italicBtn = document.createElement('button'); italicBtn.textContent = 'I'; italicBtn.style.fontStyle = 'italic'; overlay.appendChild(italicBtn);

  const alignSelect = document.createElement('select');
  ['Left', 'Center', 'Right'].forEach(v=>{
    const option = document.createElement('option'); option.value = v; option.textContent = v; alignSelect.appendChild(option);
  });
  overlay.appendChild(alignSelect);

  const delBtn = document.createElement('button'); delBtn.textContent = '🗑️'; overlay.appendChild(delBtn);
  const upBtn = document.createElement('button'); upBtn.textContent = '↑'; overlay.appendChild(upBtn);
  const downBtn = document.createElement('button'); downBtn.textContent = '↓'; overlay.appendChild(downBtn);

  let editable = null;

  block.addEventListener("contextmenu", (event) => {
    event.preventDefault();

     // First try to show the inline editing menu
    if (editable && showInlineMenu(event, editable)) {
        overlay.classList.add("hidden");
        return;
    }

    // No text selected: show the regular block menu
    if (inlineMenu) {
        inlineMenu.style.display = "none";
    }

    if (overlay.classList.contains('hidden')) {
      const overlays = document.querySelectorAll(".overlay");
      overlays.forEach(element => {
        if (!element.classList.contains('hidden')) {
          element.classList.add('hidden');
        }
      });
    }
    overlay.classList.toggle('hidden');
  });

  block.appendChild(overlay);

  if(type==='text'){
    const t = document.createElement('div');
    t.className = 'text-content medium';
    t.contentEditable = true;
    t.spellcheck = false;
    t.innerHTML = initial || '<p>Text here...</p>';
    t.style.fontFamily = 'Sans';
    editable = t;
    block.appendChild(t);

    fontSelect.addEventListener('change',()=>{ t.style.fontFamily = fontSelect.value; updateMetadata(t);});
    sizeInput.addEventListener('input',()=>{ t.style.fontSize = sizeInput.value + 'px'; updateMetadata(t);});
    boldBtn.addEventListener('click',()=>{ t.style.fontWeight = (t.style.fontWeight === '700' ? '400' : '700'); updateMetadata(t);});
    italicBtn.addEventListener('click',()=>{ t.style.fontStyle = (t.style.fontStyle === 'italic' ? 'normal' : 'italic'); updateMetadata(t);});
    alignSelect.addEventListener('change', ()=>{ t.style.textAlign = alignSelect.value; updateMetadata(t);});
  } else if(type==='image'){
    const wrap = document.createElement('div'); wrap.className='img-wrap';
    const img = document.createElement('img'); img.alt = 'uploaded image';
    if(initial) img.src = initial;
    wrap.appendChild(img);
    block.appendChild(wrap);

    fontSelect.style.display='none';
    sizeInput.style.display='none';
    boldBtn.style.display='none';
    italicBtn.style.display='none';
  } else if (type === "title"){
    const t = document.createElement('div');
    t.className = 'text-content large';
    t.contentEditable = true;
    t.spellcheck = false;
    t.innerHTML = initial || '<h1>Text here...</h1>';
    t.style.fontFamily = 'Sans';
    editable = t;
    block.appendChild(t);

    fontSelect.addEventListener('change', ()=> { t.style.fontFamily = fontSelect.value; });
    sizeInput.addEventListener('input', () => { t.style.fontSize = sizeInput.value + 'px'; });
    boldBtn.addEventListener('click', ()=> { t.style.fontWeight = (t.style.fontWeight === '700' ? '400' : '700'); });
    italicBtn.addEventListener('click', ()=> { t.style.fontStyle = (t.style.fontStyle === 'italic' ? 'normal' : 'italic'); });
    alignSelect.addEventListener('change', ()=>{ t.style.textAlign = alignSelect.value; updateMetadata(t);});
}

  delBtn.addEventListener('click',()=>{ if(confirm('Delete block?')) block.remove(); });
  upBtn.addEventListener('click',()=>{ const prev = block.previousElementSibling; if(prev) canvas.insertBefore(block, prev); });
  downBtn.addEventListener('click',()=>{ const next = block.nextElementSibling; if(next) canvas.insertBefore(next, block); });

  return block;
}

function importHTML(html, canvas) {
  const temp = document.createElement('div');
  temp.innerHTML = html;

  temp.querySelectorAll("[data-block]").forEach(div => {
    const type   = div.dataset.block;
    const font   = div.dataset.font;
    const size   = div.dataset.size;
    const bold   = div.dataset.bold;
    const italic = div.dataset.italic;

    let block;

    if (type === "image") {
      const imgElement = div.querySelector("img");
      const src = imgElement ? imgElement.src : "";
      block = createBlock("image", src);
    } else {
      block = createBlock(type, div.innerHTML.trim());
    }

    const t = block.querySelector(".text-content");
    if (t) {
        t.style.fontFamily = font;
        t.style.fontSize = size;
        t.style.fontWeight = bold;
        t.style.fontStyle = italic;
    }

    // Save metadata back to block element
    block.dataset.font = font;
    block.dataset.size = size;
    block.dataset.bold = bold;
    block.dataset.italic = italic;

    canvas.appendChild(block);
  });
}