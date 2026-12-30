import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { Dialog, DialogContent, DialogHeader, DialogTitle } from "@/components/ui/Dialog";
import { ConfirmDialog } from "@/components/ConfirmDialog";
import { useAPI } from "@/hooks/useAPI";
import { useToast } from "@/components/Toast";
import type { SectionRecord } from "@/types";

export function SectionsHome({ onEdit }: { onEdit: (id: number) => void }) {
  const api = useAPI();
  const toast = useToast();
  const queryClient = useQueryClient();
  const [open, setOpen] = useState(false);
  const [pendingDelete, setPendingDelete] = useState<SectionRecord | null>(null);
  const [form, setForm] = useState({ title: "", type: "section", context: "post", screen: "post", description: "" });

  const { data: sections = [], isLoading } = useQuery({
    queryKey: ["sections"],
    queryFn: () => api.get<SectionRecord[]>("/sections"),
  });

  const createMutation = useMutation({
    mutationFn: () => api.post<SectionRecord>("/sections", form),
    onSuccess: (section) => {
      queryClient.invalidateQueries({ queryKey: ["sections"] });
      setOpen(false);
      toast.push("Section created", "success");
      onEdit(section.id);
    },
    onError: (error: Error) => toast.push(error.message, "error"),
  });

  const deleteMutation = useMutation({
    mutationFn: (id: number) => api.del(`/sections/${id}`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["sections"] });
      toast.push("Section deleted", "success");
    },
    onError: (error: Error) => toast.push(error.message, "error"),
  });

  return (
    <div className="spider-boxes-panel">
      <div className="spider-boxes-toolbar">
        <p>{sections.length} section{sections.length === 1 ? "" : "s"}</p>
        <Button onClick={() => setOpen(true)}>New section</Button>
      </div>
      {isLoading ? <p>Loading sections…</p> : null}
      {!isLoading && sections.length === 0 ? (
        <div className="spider-boxes-empty">
          <h2>No sections yet</h2>
          <p>Create a section, drop in a row or fields, then open a post to fill it in.</p>
        </div>
      ) : (
        <div className="spider-boxes-card-grid">
          {sections.map((section) => (
            <article key={section.id} className="spider-boxes-card">
              <div>
                <h3>{section.title}</h3>
                <p>{section.description || "No description"}</p>
                <small>
                  {section.context} · {section.screen || "any screen"} · {(section.components?.length || 0) + (section.fields?.length || 0)} items
                </small>
              </div>
              <div className="spider-boxes-card-actions">
                <Button size="sm" onClick={() => onEdit(section.id)}>
                  Open builder
                </Button>
                <Button size="sm" variant="outline" onClick={() => setPendingDelete(section)}>
                  Delete
                </Button>
              </div>
            </article>
          ))}
        </div>
      )}

      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Create section</DialogTitle>
          </DialogHeader>
          <div className="spider-boxes-form-grid">
            <label>
              Title
              <input value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} />
            </label>
            <label>
              Type
              <select value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })}>
                <option value="section">Section</option>
                <option value="form">Form</option>
              </select>
            </label>
            <label>
              Context
              <select value={form.context} onChange={(e) => setForm({ ...form, context: e.target.value })}>
                <option value="post">Post</option>
                <option value="term">Term</option>
                <option value="user">User</option>
                <option value="comment">Comment</option>
                <option value="settings">Settings</option>
              </select>
            </label>
            <label>
              Screen
              <input value={form.screen} onChange={(e) => setForm({ ...form, screen: e.target.value })} placeholder="post, page, product, category…" />
            </label>
            <label className="span-2">
              Description
              <textarea value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} />
            </label>
          </div>
          <div className="mt-4 flex justify-end gap-2">
            <Button variant="outline" onClick={() => setOpen(false)}>
              Cancel
            </Button>
            <Button disabled={!form.title || createMutation.isPending} onClick={() => createMutation.mutate()}>
              Create and open
            </Button>
          </div>
        </DialogContent>
      </Dialog>

      <ConfirmDialog
        open={!!pendingDelete}
        title="Delete section"
        message={`Delete “${pendingDelete?.title}” and its layout?`}
        onOpenChange={(next) => !next && setPendingDelete(null)}
        onConfirm={() => pendingDelete && deleteMutation.mutate(pendingDelete.id)}
      />
    </div>
  );
}
