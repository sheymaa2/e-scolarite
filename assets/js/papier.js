// Une feuille de papier souple, dessinée par la carte graphique (WebGL).
//
// Le papier ne s'étire pas : il se plie dans UNE direction à la fois, il est plus souple vers
// ses bords, et sa lumière change quand il se plie. On part de l'image rendue dans Blender ;
// le programme ci-dessous calcule la hauteur du papier en chaque point d'une grille, décale
// l'image d'autant, puis l'éclaircit ou l'assombrit selon la pente.
//
//   const papier = creerPapier(toile, image, place);
//   papier.dessiner(pli, coin, angle);
(function () {
    // Le pli est calculé sur une grille de points, pas pour chaque pixel : beaucoup plus rapide
    const GRILLE = { x: 16, y: 20 };

    const SOMMETS = `#version 300 es
        in vec2 point;                        // 0..1, origine en haut à gauche
        out vec2 uv;
        out float lumiere;
        uniform vec2 fenetre;                 // partie de l'image montrée : bord gauche, largeur
        uniform vec3 place;                   // milieu de la feuille (pixels de l'image), inclinaison
        uniform float pli, coinLeve, angle;
        const vec2 IMAGE = vec2(1840.0, 860.0);
        const vec2 DEMI = vec2(212.0, 270.0); // demi-taille de la feuille

        // Hauteur du papier : un pli cylindrique (le long de « angle »), et un coin bas plus souple
        float hauteur(vec2 p) {
            vec2 q = p - place.xy;
            float c = cos(place.z), s = sin(place.z);
            q = vec2(c * q.x - s * q.y, s * q.x + c * q.y) / DEMI;          // repère de la feuille, -1..1
            float t = dot(q, vec2(cos(angle), sin(angle)));
            float bord = max(0.0, dot(q, vec2(0.62, 0.78)) - 0.35);
            return pli * (t * t - 0.3) + coinLeve * bord * bord;
        }

        void main() {
            uv = vec2(fenetre.x + point.x * fenetre.y, point.y);
            vec2 p = uv * IMAGE;
            float h = hauteur(p);
            vec2 pente = vec2(hauteur(p + vec2(2.0, 0.0)) - h, hauteur(p + vec2(0.0, 2.0)) - h) / 2.0;

            // Lumière en haut à gauche, comme dans Blender
            lumiere = clamp(1.0 + dot(pente, vec2(0.75, 0.95)), 0.8, 1.1);

            // Vu un peu d'en haut : ce qui se lève monte à l'écran ; ce qui penche paraît plus court
            p -= vec2(0.18, 0.62) * h + (p - place.xy) * dot(pente, pente) * 0.6;
            vec2 ecran = vec2((p.x / IMAGE.x - fenetre.x) / fenetre.y, p.y / IMAGE.y);
            gl_Position = vec4(ecran.x * 2.0 - 1.0, 1.0 - ecran.y * 2.0, 0.0, 1.0);
        }`;

    // Pour chaque pixel, il ne reste qu'à lire l'image et appliquer la lumière
    const PIXELS = `#version 300 es
        precision mediump float;
        in vec2 uv;
        in float lumiere;
        out vec4 couleur;
        uniform sampler2D feuille;
        void main() {
            vec4 papier = texture(feuille, uv, -0.6);
            couleur = vec4(min(papier.rgb * lumiere, papier.a), papier.a);
        }`;

    // Les triangles de la grille
    function grille() {
        const points = [];
        for (let j = 0; j < GRILLE.y; j++) {
            for (let i = 0; i < GRILLE.x; i++) {
                const [g, d, h, b] = [i / GRILLE.x, (i + 1) / GRILLE.x, j / GRILLE.y, (j + 1) / GRILLE.y];
                points.push(g, h, d, h, g, b, d, h, d, b, g, b);
            }
        }
        return new Float32Array(points);
    }

    function programme(gl) {
        const p = gl.createProgram();
        [[gl.VERTEX_SHADER, SOMMETS], [gl.FRAGMENT_SHADER, PIXELS]].forEach(function ([type, source]) {
            const s = gl.createShader(type);
            gl.shaderSource(s, source);
            gl.compileShader(s);
            gl.attachShader(p, s);
        });
        gl.linkProgram(p);
        if (!gl.getProgramParameter(p, gl.LINK_STATUS)) {
            throw new Error('Papier : ' + gl.getProgramInfoLog(p));
        }
        return p;
    }

    function texture(gl, image) {
        gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
        gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, true);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, image);
        gl.generateMipmap(gl.TEXTURE_2D);     // le texte reste net et ne scintille pas
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_NEAREST);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    }

    // place : { gauche, largeur (de 0 à 1) ; x, y (pixels de l'image) ; inclinaison (degrés) }
    window.creerPapier = function (toile, image, place) {
        const gl = toile.getContext('webgl2', {
            antialias: false, depth: false, stencil: false,   // inutiles ici, et coûteux
        });
        if (!gl) {
            return null;                      // pas de WebGL : la page garde l'image fixe
        }
        const p = programme(gl);
        const points = grille();
        gl.useProgram(p);
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(gl.ARRAY_BUFFER, points, gl.STATIC_DRAW);
        gl.enableVertexAttribArray(gl.getAttribLocation(p, 'point'));
        gl.vertexAttribPointer(gl.getAttribLocation(p, 'point'), 2, gl.FLOAT, false, 0, 0);

        texture(gl, image);
        const u = {};
        ['feuille', 'fenetre', 'place', 'pli', 'coinLeve', 'angle']
            .forEach((nom) => { u[nom] = gl.getUniformLocation(p, nom); });
        gl.uniform1i(u.feuille, 0);
        gl.uniform2f(u.fenetre, place.gauche, place.largeur);
        gl.uniform3f(u.place, place.x, place.y, place.inclinaison * Math.PI / 180);

        return {
            dessiner(pli, coin, angle) {
                gl.viewport(0, 0, toile.width, toile.height);
                gl.uniform1f(u.pli, pli);
                gl.uniform1f(u.coinLeve, coin);
                gl.uniform1f(u.angle, angle);
                gl.clear(gl.COLOR_BUFFER_BIT);
                gl.drawArrays(gl.TRIANGLES, 0, points.length / 2);
            },
        };
    };
})();
