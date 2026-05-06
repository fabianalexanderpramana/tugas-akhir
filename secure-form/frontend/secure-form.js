class SecureForm extends HTMLElement {
  connectedCallback() {
    const action = this.getAttribute("action") || "";
    const method = this.getAttribute("method") || "POST";
    const csrfEndpoint = (
      this.getAttribute("csrf-endpoint") || "secure-form/backend/verify.php"
    ).trim();

    /**
         Atribut <secure-form>:
         * - csrf-methods: pilihan metode.
         *   pilihan:
         *   - synchronizer (syn)         -> token disimpan di SESSION, dikirim lewat hidden input
         *   - signed-double-submit (sds) -> token dikirim lewat hidden input + cookie "csrf_cookie" bertanda tangan (HMAC)
         *   default: keduanya aktif
         *
         * - csrf-samesite: Strict | Lax | None (default Strict)
         *   hanya saat metode signed-double-submit aktif (karena memakai cookie).
         */
    const methodsAttr = (this.getAttribute("csrf-methods") || "syn,sds")
      .split(",")
      .map((s) => s.trim())
      .filter(Boolean);

    const sameSiteAttr = (
      this.getAttribute("csrf-samesite") || "Strict"
    ).trim();

    const params = new URLSearchParams();
    params.set("get_token", "1"); //request CSRF token ke backend
    if (methodsAttr.length) params.set("methods", methodsAttr.join(",")); //jika ada csrf-methods
    if (sameSiteAttr) params.set("samesite", sameSiteAttr); //jika ada csrf-samesite

    fetch(`${csrfEndpoint}?${params.toString()}`, {
      //request CSRF token ke backend
      credentials: "include", //"include": cookie dari setcookie() disimpan di browser.
    })
      .then((res) => res.json()) //ubah response ke JSON
      .then((data) => {
        //simpan ke var data
        const form = document.createElement("form"); //membuat elemen form html
        form.action = action; //set action form
        form.method = method; //set method form

        // memindahkan  isi <secure-form> ke dalam <form> asli, browser submit (POST) ke submit.php
        while (this.firstChild) {
          form.appendChild(this.firstChild);
        }

        // hidden input, divalidasi submit.php (Csrf::validate)
        const hidden = document.createElement("input"); //membuat var input token
        hidden.type = "hidden"; //set type hidden
        hidden.name = "csrf_token"; //set name input token
        const m = methodsAttr.map((s) => s.toLowerCase());
        const wantsSigned =
          m.includes("signed-double-submit") || m.includes("sds"); //cek form memakai sds
        //jika sds dan backend kirim signed_token pakai signed_token, jika tidak pakai token biasa
        hidden.value =
          wantsSigned && data.signed_token ? data.signed_token : data.token;
        form.appendChild(hidden); //tambah hidden input token ke form

        // mengganti tag <secure-form> menjadi <form> html
        this.replaceWith(form);
      });
  }
}

customElements.define("secure-form", SecureForm);
