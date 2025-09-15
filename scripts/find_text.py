import sys
import json
from pdfminer.high_level import extract_pages
from pdfminer.layout import LTTextContainer

if len(sys.argv) < 3:
    print("ERROR: Argumen kurang")
    sys.exit(1)

pdf_path = sys.argv[1]
search_text = sys.argv[2]

found = False
for page_number, page_layout in enumerate(extract_pages(pdf_path), start=1):
    page_height = page_layout.bbox[3]  # tinggi halaman

    for element in page_layout:
        if isinstance(element, LTTextContainer):
            text = element.get_text().strip()
            if search_text in text:
                (x0, y0, x1, y1) = element.bbox

                # Konversi Y agar sesuai FPDI (origin top-left)
                fpdi_y = page_height - y1  

                result = {
                    "page": page_number,
                    "x": x0,
                    "y": fpdi_y
                }

                print(json.dumps(result))
                found = True
                sys.exit(0)

if not found:
    print("NOT FOUND")
