# Simulador OpenSCAD 3D

Ferramenta standalone (um único arquivo `index.html`) para colar/abrir código
`.scad` e ver o preview 3D no navegador — sem instalar o OpenSCAD.

## Como usar

Basta abrir `index.html` em um navegador moderno (Chrome, Edge, Firefox).
Não precisa de servidor nem de build; é só um arquivo estático.

- Cole ou digite código OpenSCAD no editor à esquerda e clique em
  **Renderizar** (ou `Ctrl+Enter`).
- **Abrir .scad** carrega um arquivo local (também aceita arrastar e soltar
  sobre o editor).
- **Salvar .scad** baixa o código atual.
- **Exportar STL** baixa a malha gerada pela última renderização.
- O menu **Exemplos** tem alguns modelos prontos (cubo, esfera, `difference`,
  loop com rotação, engrenagem simplificada, suporte com furos).
- No canto superior direito do visualizador: centralizar vista, alternar
  wireframe, alternar grade/eixos e auto-rotação.

## Como funciona

- O motor de renderização é o próprio **OpenSCAD compilado para WebAssembly**
  (`openscad-wasm`), carregado via CDN (jsDelivr) e executado inteiramente no
  navegador — o mesmo parser/engine do OpenSCAD "de verdade", então suporta
  `module`, `difference`/`union`/`intersection`, `for`, `translate`/`rotate`,
  variáveis `$fn`, etc.
- O resultado (STL em ASCII) é carregado com `STLLoader` do **three.js** e
  exibido em um `<canvas>` com `OrbitControls` (arraste para rotacionar, roda
  do mouse para zoom).

## Requisitos e limitações

- Requer conexão com a internet no primeiro carregamento (baixa ~14&nbsp;MB
  do módulo WebAssembly do OpenSCAD e os módulos do three.js via CDN). Depois
  de carregado, as renderizações seguintes são rápidas e não fazem novas
  requisições de rede.
- Não suporta `include`/`use` de arquivos externos nem bibliotecas locais,
  pois roda em um sistema de arquivos virtual isolado no navegador.
- Modelos muito complexos podem demorar mais para renderizar (o WASM roda em
  uma única thread).
