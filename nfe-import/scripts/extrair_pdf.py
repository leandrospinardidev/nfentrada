#!/usr/bin/env python3
"""Extrai texto de PDF para processamento da NF-e."""
import sys

try:
    import pdfplumber
except ImportError:
    print("Instale pdfplumber: pip install pdfplumber", file=sys.stderr)
    sys.exit(1)


def main():
    if len(sys.argv) < 3:
        print("Uso: extrair_pdf.py entrada.pdf saida.txt", file=sys.stderr)
        sys.exit(1)

    entrada, saida = sys.argv[1], sys.argv[2]
    linhas = []

    with pdfplumber.open(entrada) as pdf:
        for page in pdf.pages:
            texto = page.extract_text() or ""
            if texto.strip():
                linhas.append(texto)

    with open(saida, "w", encoding="utf-8") as f:
        f.write("\n\n".join(linhas))

    print(f"Extraído: {len(linhas)} página(s) -> {saida}")


if __name__ == "__main__":
    main()
