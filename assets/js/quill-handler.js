let quill = null;

/**
 * Initialize Quill Editor
 */
function initializeQuillEditor(existingContent = "") {
  const editorContainer = document.getElementById("quill-editor");
  if (!editorContainer) {
    console.error("Quill editor container not found");
    return;
  }

  // Custom toolbar configuration
  const toolbarOptions = [
    [{ header: [1, 2, 3, 4, 5, 6, false] }],
    [{ font: [] }],
    [{ size: ["small", false, "large", "huge"] }],

    ["bold", "italic", "underline", "strike"],
    [{ color: [] }, { background: [] }],
    [{ script: "sub" }, { script: "super" }],

    ["blockquote", "code-block"],
    [{ list: "ordered" }, { list: "bullet" }],
    [{ indent: "-1" }, { indent: "+1" }],
    [{ align: [] }],

    ["link", "image"],
    ["clean"],
  ];

  // Initialize Quill
  quill = new Quill("#quill-editor", {
    theme: "snow",
    modules: {
      toolbar: toolbarOptions,
      syntax: false,
    },
    placeholder: "Start writing your amazing article here...",
  });

  // Expose to window for validation scripts
  window.quill = quill;

  // Set existing content if provided
  if (existingContent) {
    quill.root.innerHTML = existingContent;
  }

  // Auto-save to hidden textarea on content change
  quill.on("text-change", function () {
    const html = quill.root.innerHTML;
    document.getElementById("content").value = html;
  });
}

/**
 * Get Quill editor content as HTML
 */
function getQuillContent() {
  if (!quill) {
    console.error("Quill editor not initialized");
    return "";
  }
  return quill.root.innerHTML;
}

/**
 * Set Quill editor content
 */
function setQuillContent(html) {
  if (!quill) {
    console.error("Quill editor not initialized");
    return;
  }
  quill.root.innerHTML = html;
}

/**
 * Clear Quill editor content
 */
function clearQuillContent() {
  if (!quill) {
    console.error("Quill editor not initialized");
    return;
  }
  quill.setText("");
}
