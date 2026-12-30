import { useEffect, useMemo, useState } from "react";
import { DndContext, PointerSensor, closestCenter, useSensor, useSensors, type DragEndEvent } from "@dnd-kit/core";
import { SortableContext, arrayMove, useSortable, verticalListSortingStrategy } from "@dnd-kit/sortable";
import { CSS } from "@dnd-kit/utilities";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { useAPI } from "@/hooks/useAPI";
import { useToast } from "@/components/Toast";
import type { FieldRecord, SectionRecord, TreeNode, TypeRecord } from "@/types";

function nodeKey(node: TreeNode, index: number) {
  return String(node.slug || node.id || `${node.kind}-${node.type}-${index}`);
}

function SortableNode({
  node,
  index,
  selected,
  onSelect,
  onChange,
}: {
  node: TreeNode;
  index: number;
  selected: string | null;
  onSelect: (key: string) => void;
  onChange: (next: TreeNode) => void;
}) {
  const key = nodeKey(node, index);
  const { attributes, listeners, setNodeRef, transform, transition } = useSortable({ id: key });
  const style = { transform: CSS.Transform.toString(transform), transition };

  return (
    <div ref={setNodeRef} style={style} className={`spider-boxes-builder-node ${selected === key ? "is-selected" : ""}`}>
      <div className="spider-boxes-builder-node-head">
        <button className="spider-boxes-drag" {...attributes} {...listeners} type="button">
          ::
        </button>
        <button type="button" className="spider-boxes-builder-node-title" onClick={() => onSelect(key)}>
          <strong>{node.title || node.type}</strong>
          <span>
            {node.kind} · {node.type}
          </span>
        </button>
      </div>
      {node.kind === "component" ? (
        <div className="spider-boxes-builder-children">
          {(node.children || []).map((child, childIndex) => (
            <div key={nodeKey(child, childIndex)} className="spider-boxes-builder-child">
              <div className="spider-boxes-builder-node-head">
                <button type="button" className="spider-boxes-builder-node-title" onClick={() => onSelect(nodeKey(child, childIndex))}>
                  <strong>{child.title || child.type}</strong>
                  <span>
                    {child.kind} · {child.type}
                  </span>
                </button>
              </div>
              <div className="spider-boxes-builder-fields">
                {(child.fields || []).map((field, fieldIndex) => (
                  <button key={nodeKey(field, fieldIndex)} type="button" className="spider-boxes-chip" onClick={() => onSelect(nodeKey(field, fieldIndex))}>
                    {field.title}
                  </button>
                ))}
                <button
                  type="button"
                  className="spider-boxes-chip is-add"
                  onClick={() =>
                    onChange({
                      ...node,
                      children: (node.children || []).map((item, i) =>
                        i === childIndex
                          ? {
                              ...item,
                              fields: [
                                ...(item.fields || []),
                                { kind: "field", type: "text", title: "New field", slug: `field-${Date.now()}` },
                              ],
                            }
                          : item
                      ),
                    })
                  }
                >
                  + Field
                </button>
              </div>
            </div>
          ))}
          {["row", "accordion", "tabs"].includes(node.type) ? (
            <Button
              size="sm"
              variant="outline"
              onClick={() => {
                const childType = node.type === "row" ? "column" : node.type === "accordion" ? "pane" : "tab";
                onChange({
                  ...node,
                  children: [...(node.children || []), { kind: "component", type: childType, title: `${childType} ${(node.children || []).length + 1}`, children: [], fields: [] }],
                });
              }}
            >
              Add {node.type === "row" ? "column" : node.type === "accordion" ? "pane" : "tab"}
            </Button>
          ) : null}
        </div>
      ) : null}
    </div>
  );
}

export function SectionBuilder({ sectionId, onBack }: { sectionId: number; onBack: () => void }) {
  const api = useAPI();
  const toast = useToast();
  const queryClient = useQueryClient();
  const sensors = useSensors(useSensor(PointerSensor));
  const [nodes, setNodes] = useState<TreeNode[]>([]);
  const [selected, setSelected] = useState<string | null>(null);
  const [meta, setMeta] = useState({ title: "", context: "post", screen: "post", description: "" });

  const { data: section } = useQuery({
    queryKey: ["section-tree", sectionId],
    queryFn: () => api.get<SectionRecord>(`/sections/${sectionId}/tree`),
  });
  const { data: fieldTypes = [] } = useQuery({
    queryKey: ["field-types"],
    queryFn: () => api.get<TypeRecord[]>("/field-types"),
  });
  const { data: library = [] } = useQuery({
    queryKey: ["fields-library"],
    queryFn: () => api.get<FieldRecord[]>("/fields?scope=library"),
  });

  useEffect(() => {
    if (!section) return;
    setMeta({
      title: section.title,
      context: section.context,
      screen: section.screen,
      description: section.description || "",
    });
    setNodes(section.nodes || [...(section.fields || []), ...(section.components || [])]);
  }, [section]);

  const selectedNode = useMemo(() => {
    const walk = (items: TreeNode[]): TreeNode | null => {
      for (const [index, item] of items.entries()) {
        if (nodeKey(item, index) === selected) return item;
        const nested = walk([...(item.children || []), ...(item.fields || [])]);
        if (nested) return nested;
      }
      return null;
    };
    return walk(nodes);
  }, [nodes, selected]);

  const saveMutation = useMutation({
    mutationFn: async () => {
      await api.put(`/sections/${sectionId}`, meta);
      return api.put(`/sections/${sectionId}/tree`, { nodes });
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["sections"] });
      queryClient.invalidateQueries({ queryKey: ["section-tree", sectionId] });
      toast.push("Layout saved", "success");
    },
    onError: (error: Error) => toast.push(error.message, "error"),
  });

  const addField = (type = "text", title = "New field") => {
    setNodes((current) => [...current, { kind: "field", type, title, slug: `${type}-${Date.now()}` }]);
  };

  const addLayout = (type: "row" | "accordion" | "tabs") => {
    const childType = type === "row" ? "column" : type === "accordion" ? "pane" : "tab";
    const children =
      type === "row"
        ? [
            { kind: "component" as const, type: "column", title: "Column 1", width: "6/12", fields: [] },
            { kind: "component" as const, type: "column", title: "Column 2", width: "6/12", fields: [] },
          ]
        : [{ kind: "component" as const, type: childType, title: `${childType} 1`, fields: [] }];
    setNodes((current) => [...current, { kind: "component", type, title: type[0].toUpperCase() + type.slice(1), children, fields: [] }]);
  };

  const onDragEnd = (event: DragEndEvent) => {
    const { active, over } = event;
    if (!over || active.id === over.id) return;
    const oldIndex = nodes.findIndex((node, index) => nodeKey(node, index) === active.id);
    const newIndex = nodes.findIndex((node, index) => nodeKey(node, index) === over.id);
    if (oldIndex >= 0 && newIndex >= 0) {
      setNodes(arrayMove(nodes, oldIndex, newIndex));
    }
  };

  const updateSelected = (patch: Partial<TreeNode>) => {
    const walk = (items: TreeNode[]): TreeNode[] =>
      items.map((item, index) => {
        if (nodeKey(item, index) === selected) {
          return { ...item, ...patch };
        }
        return {
          ...item,
          children: item.children ? walk(item.children) : item.children,
          fields: item.fields ? walk(item.fields) : item.fields,
        };
      });
    setNodes((current) => walk(current));
  };

  return (
    <div className="spider-boxes-builder">
      <div className="spider-boxes-toolbar">
        <Button variant="outline" onClick={onBack}>
          Back
        </Button>
        <Button onClick={() => saveMutation.mutate()} disabled={saveMutation.isPending}>
          Save layout
        </Button>
      </div>
      <div className="spider-boxes-builder-grid">
        <aside className="spider-boxes-palette">
          <h3>Layout</h3>
          <Button variant="outline" onClick={() => addLayout("row")}>
            Row
          </Button>
          <Button variant="outline" onClick={() => addLayout("accordion")}>
            Accordion
          </Button>
          <Button variant="outline" onClick={() => addLayout("tabs")}>
            Tabs
          </Button>
          <h3>Fields</h3>
          {fieldTypes.map((type) => (
            <button key={type.type} type="button" className="spider-boxes-palette-item" onClick={() => addField(type.type, type.name)}>
              {type.name}
            </button>
          ))}
          <h3>Library</h3>
          {library.map((field) => (
            <button
              key={field.id}
              type="button"
              className="spider-boxes-palette-item"
              onClick={() =>
                setNodes((current) => [
                  ...current,
                  { kind: "field", type: field.type, title: field.title, slug: `${field.slug}-${Date.now()}`, description: field.description, settings: field.settings },
                ])
              }
            >
              {field.title}
            </button>
          ))}
        </aside>
        <section className="spider-boxes-canvas">
          <div className="spider-boxes-form-grid">
            <label>
              Title
              <input value={meta.title} onChange={(e) => setMeta({ ...meta, title: e.target.value })} />
            </label>
            <label>
              Screen
              <input value={meta.screen} onChange={(e) => setMeta({ ...meta, screen: e.target.value })} />
            </label>
            <label>
              Context
              <select value={meta.context} onChange={(e) => setMeta({ ...meta, context: e.target.value })}>
                <option value="post">Post</option>
                <option value="term">Term</option>
                <option value="user">User</option>
                <option value="comment">Comment</option>
                <option value="settings">Settings</option>
              </select>
            </label>
            <label className="span-2">
              Description
              <textarea value={meta.description} onChange={(e) => setMeta({ ...meta, description: e.target.value })} />
            </label>
          </div>
          <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={onDragEnd}>
            <SortableContext items={nodes.map((node, index) => nodeKey(node, index))} strategy={verticalListSortingStrategy}>
              {nodes.length === 0 ? <div className="spider-boxes-empty">Drop fields or layout blocks here.</div> : null}
              {nodes.map((node, index) => (
                <SortableNode
                  key={nodeKey(node, index)}
                  node={node}
                  index={index}
                  selected={selected}
                  onSelect={setSelected}
                  onChange={(next) => setNodes((current) => current.map((item, i) => (i === index ? next : item)))}
                />
              ))}
            </SortableContext>
          </DndContext>
        </section>
        <aside className="spider-boxes-inspector">
          <h3>Inspector</h3>
          {selectedNode ? (
            <div className="spider-boxes-form-grid">
              <label>
                Title
                <input value={selectedNode.title || ""} onChange={(e) => updateSelected({ title: e.target.value })} />
              </label>
              <label>
                Type
                <input value={selectedNode.type} disabled />
              </label>
              {selectedNode.kind === "field" ? (
                <>
                  <label className="span-2">
                    Description
                    <textarea value={String(selectedNode.description || "")} onChange={(e) => updateSelected({ description: e.target.value })} />
                  </label>
                  <label>
                    Placeholder
                    <input value={String(selectedNode.placeholder || "")} onChange={(e) => updateSelected({ placeholder: e.target.value })} />
                  </label>
                </>
              ) : null}
              {selectedNode.type === "column" ? (
                <label>
                  Width
                  <select value={String(selectedNode.width || "auto")} onChange={(e) => updateSelected({ width: e.target.value })}>
                    <option value="auto">Auto</option>
                    <option value="4/12">33%</option>
                    <option value="6/12">50%</option>
                    <option value="12/12">100%</option>
                  </select>
                </label>
              ) : null}
            </div>
          ) : (
            <p>Select a node to edit its settings.</p>
          )}
        </aside>
      </div>
    </div>
  );
}
