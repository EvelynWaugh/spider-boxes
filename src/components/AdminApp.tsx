import { useMemo, useState } from "react";
import { FieldsLibrary } from "@/components/FieldsLibrary";
import { SectionBuilder } from "@/components/builder/SectionBuilder";
import { SectionsHome } from "@/components/SectionsHome";
import { TypesCatalog } from "@/components/TypesCatalog";
import { ReviewsApp } from "@/components/ReviewsApp";

const NAV = [
  { id: "sections", label: "Sections" },
  { id: "fields", label: "Fields" },
  { id: "types", label: "Types" },
  { id: "reviews", label: "Reviews" },
] as const;

type NavId = (typeof NAV)[number]["id"];

export function AdminApp() {
  const [view, setView] = useState<NavId>("sections");
  const [editingSectionId, setEditingSectionId] = useState<number | null>(null);

  const title = useMemo(() => {
    if (editingSectionId) return "Section builder";
    return NAV.find((item) => item.id === view)?.label ?? "Spider Boxes";
  }, [editingSectionId, view]);

  return (
    <div className="spider-boxes-shell">
      <aside className="spider-boxes-sidebar">
        <div className="spider-boxes-brand">
          <span className="spider-boxes-brand-mark">SB</span>
          <div>
            <strong>Spider Boxes</strong>
            <p>Meta box builder</p>
          </div>
        </div>
        <nav>
          {NAV.map((item) => (
            <button
              key={item.id}
              className={view === item.id && !editingSectionId ? "is-active" : ""}
              onClick={() => {
                setView(item.id);
                setEditingSectionId(null);
              }}
            >
              {item.label}
            </button>
          ))}
        </nav>
      </aside>
      <main className="spider-boxes-main">
        <header className="spider-boxes-main-header">
          <div>
            <h1>{title}</h1>
            <p>Compose sections from rows, tabs, accordions, and fields, then attach them to WordPress screens.</p>
          </div>
        </header>
        {editingSectionId ? (
          <SectionBuilder sectionId={editingSectionId} onBack={() => setEditingSectionId(null)} />
        ) : view === "sections" ? (
          <SectionsHome onEdit={setEditingSectionId} />
        ) : view === "fields" ? (
          <FieldsLibrary />
        ) : view === "types" ? (
          <TypesCatalog />
        ) : (
          <ReviewsApp />
        )}
      </main>
    </div>
  );
}
