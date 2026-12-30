import { useQuery } from "@tanstack/react-query";
import { useAPI } from "@/hooks/useAPI";
import type { TypeRecord } from "@/types";

function TypeTable({ title, rows }: { title: string; rows: TypeRecord[] }) {
  return (
    <section className="spider-boxes-panel">
      <h2>{title}</h2>
      <table className="spider-boxes-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Type</th>
            <th>Supports</th>
          </tr>
        </thead>
        <tbody>
          {rows.map((row) => (
            <tr key={row.type}>
              <td>{row.name}</td>
              <td>{row.type}</td>
              <td>{(row.supports || []).join(", ")}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </section>
  );
}

export function TypesCatalog() {
  const api = useAPI();
  const fieldTypes = useQuery({ queryKey: ["field-types"], queryFn: () => api.get<TypeRecord[]>("/field-types") });
  const componentTypes = useQuery({ queryKey: ["component-types"], queryFn: () => api.get<TypeRecord[]>("/component-types") });
  const sectionTypes = useQuery({ queryKey: ["section-types"], queryFn: () => api.get<TypeRecord[]>("/section-types") });

  return (
    <div className="spider-boxes-stack">
      <TypeTable title="Field types" rows={fieldTypes.data || []} />
      <TypeTable title="Component types" rows={componentTypes.data || []} />
      <TypeTable title="Section types" rows={sectionTypes.data || []} />
    </div>
  );
}
